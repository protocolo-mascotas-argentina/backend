<?php

namespace App\Services\Comparison;

use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\PetComparison;
use App\Services\Process\Geo\BoundingBox;
use App\Services\Process\Geo\DistanceCalc;
use App\Services\Process\Geo\RadiusCalc;
use App\Services\Process\PetCompare\PetCompare;
use App\Utils\Enums\PostStatus;
use Carbon\Carbon;
use Exception;
use Illuminate\Database\Eloquent\Builder;

/**
 * Scores lost vs found pairs, from either side, and hands every plausible pair
 * to the alerter and the photo check. Targeted scans run one post as soon as it
 * goes live or changes; the weekly sweep walks every active lost pet.
 */
class FoundPetScanner
{
    public const DEFAULT_RADIUS = 60;

    public function __construct(
        private readonly PetCompare $petCompare,
        private readonly DistanceCalc $distanceCalc,
        private readonly RadiusCalc $radiusCalc,
        private readonly MatchAlerter $alerter,
        private readonly EnginePhotoCheck $photoCheck,
    ) {}

    /**
     * @param  Carbon|null  $skipComparedSince  pairs compared after this moment are left alone
     * @return int alerts raised
     */
    public function scanLostPet(LostPet $lostPet, int $defaultRadius = self::DEFAULT_RADIUS, int $margin = 0, ?Carbon $skipComparedSince = null): int
    {
        $lostPet->loadMissing(['location', 'petable.tags']);

        if ($lostPet->status !== PostStatus::ACTIVE->value
            || $lostPet->petable === null
            || $lostPet->location?->lat === null) {
            return 0;
        }

        $radius = $this->radiusCalc->determine($lostPet, $defaultRadius);

        $foundPets = $this->foundPetsAround($lostPet, $radius, $margin)->get();

        if ($foundPets->isEmpty()) {
            return 0;
        }

        $recentlyComparedIds = $skipComparedSince === null
            ? collect()
            : PetComparison::where('lost_pet_id', $lostPet->id)
                ->whereIn('found_pet_id', $foundPets->pluck('id'))
                ->where('updated_at', '>=', $skipComparedSince)
                ->pluck('found_pet_id')
                ->flip();

        $alerts = 0;

        foreach ($foundPets as $foundPet) {
            if ($recentlyComparedIds->has($foundPet->id) || $foundPet->petable === null) {
                continue;
            }

            $alerts += $this->compare($lostPet, $foundPet, $radius, $this->distance($lostPet, $foundPet));
        }

        return $alerts;
    }

    /**
     * Score only the found posts inside the lost pet's current radius that were
     * never compared with it: the ones its daily-growing radius has just reached.
     *
     * @return int alerts raised
     */
    public function scanUncompared(LostPet $lostPet): int
    {
        $lostPet->loadMissing(['location', 'petable.tags']);

        if ($lostPet->status !== PostStatus::ACTIVE->value
            || $lostPet->petable === null
            || $lostPet->location?->lat === null) {
            return 0;
        }

        $radius = $this->radiusCalc->determine($lostPet, self::DEFAULT_RADIUS);

        $foundPets = $this->foundPetsAround($lostPet, $radius)
            ->whereDoesntHave('comparisons', fn (Builder $query) => $query->where('lost_pet_id', $lostPet->id))
            ->get();

        $alerts = 0;

        foreach ($foundPets as $foundPet) {
            if ($foundPet->petable !== null) {
                $alerts += $this->compare($lostPet, $foundPet, $radius, $this->distance($lostPet, $foundPet));
            }
        }

        return $alerts;
    }

    /**
     * @return Builder<FoundPet>
     */
    private function foundPetsAround(LostPet $lostPet, int $radius, int $margin = 0): Builder
    {
        $box = BoundingBox::around($lostPet->location->lat, $lostPet->location->lng, $radius);

        return FoundPet::where('species', $lostPet->species)
            ->whereIn('gender', [$lostPet->gender, 'U'])
            ->where('found_at', '>=', $lostPet->lost_at->copy()->subDays($margin))
            ->whereHas('location', $box->constraint())
            ->with(['location', 'petable.tags'])
            ->where('status', PostStatus::ACTIVE->value);
    }

    /**
     * Score one new or changed found post against every active lost pet whose
     * search radius reaches it.
     *
     * @return int alerts raised
     */
    public function scanFoundPet(FoundPet $foundPet): int
    {
        $foundPet->loadMissing(['location', 'petable.tags']);

        if ($foundPet->status !== PostStatus::ACTIVE->value
            || $foundPet->petable === null
            || $foundPet->location?->lat === null) {
            return 0;
        }

        $outerBox = BoundingBox::around($foundPet->location->lat, $foundPet->location->lng, RadiusCalc::MAX_RADUIS);

        $lostPets = LostPet::where('species', $foundPet->species)
            ->when($foundPet->gender !== 'U', fn ($query) => $query->where('gender', $foundPet->gender))
            ->where('lost_at', '<=', $foundPet->found_at)
            ->where('status', PostStatus::ACTIVE->value)
            ->whereHas('petable')
            ->whereHas('location', $outerBox->constraint())
            ->with(['location', 'petable.tags'])
            ->get();

        $alerts = 0;

        foreach ($lostPets as $lostPet) {
            $radius = $this->radiusCalc->determine($lostPet, self::DEFAULT_RADIUS);
            $distance = $this->distance($lostPet, $foundPet);

            if ($distance === null || $distance > $radius) {
                continue;
            }

            $alerts += $this->compare($lostPet, $foundPet, $radius, $distance);
        }

        return $alerts;
    }

    private function distance(LostPet $lostPet, FoundPet $foundPet): ?float
    {
        try {
            return $this->distanceCalc->calculate(
                $lostPet->location->lat,
                $lostPet->location->lng,
                $foundPet->location->lat,
                $foundPet->location->lng
            );
        } catch (Exception $e) {
            logger()->error("Distance Calculation Error: {$e->getMessage()}");

            return null;
        }
    }

    /**
     * @return int 1 when the pair raised an alert
     */
    private function compare(LostPet $lostPet, FoundPet $foundPet, int $radius, ?float $distance): int
    {
        try {
            $score = $this->petCompare->getScore($lostPet->petable, $foundPet->petable, $distance, $radius);
            $matchPercentage = $this->petCompare->getMatchPercentage($score);
        } catch (Exception $e) {
            logger()->error("Unable to Compare Pets: {$e->getMessage()}");
            $score = 0;
            $matchPercentage = 0;
        }

        $petComparison = PetComparison::updateOrCreate([
            'lost_pet_id' => $lostPet->id,
            'found_pet_id' => $foundPet->id,
        ], [
            'score' => $score,
            'match' => $matchPercentage,
            'version' => $this->petCompare->getVersion(),
            'distance' => intval($distance),
        ]);

        if ($petComparison->match < $this->alerter->escalationFloor()) {
            return 0;
        }

        $alerted = $this->alerter->evaluate($petComparison);

        $this->photoCheck->requestFor($petComparison);

        return $alerted ? 1 : 0;
    }
}
