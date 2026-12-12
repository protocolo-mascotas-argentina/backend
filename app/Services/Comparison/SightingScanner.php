<?php

namespace App\Services\Comparison;

use App\Models\LostPet;
use App\Models\PetSightseeing;
use App\Models\SeenPet;
use App\Services\Process\Geo\BoundingBox;
use App\Services\Process\Geo\DistanceCalc;
use App\Services\Process\Geo\RadiusCalc;
use App\Services\Process\PetCompare\PetCompare;
use App\Services\QuickSighting\SighterMatchAlerts;
use App\Utils\Enums\PostStatus;
use Carbon\Carbon;
use Exception;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;

/**
 * Scores lost vs seen pairs, from either side, and hands every plausible pair
 * to the alerter and the photo check. The periodic scanner walks every active
 * lost pet; targeted scans run one post as soon as it appears or changes.
 */
class SightingScanner
{
    public const DEFAULT_RADIUS = 60;

    /**
     * Rows per upsert statement, so a lost pet with thousands of nearby
     * sightings cannot build a single statement past max_allowed_packet.
     */
    private const UPSERT_CHUNK_SIZE = 500;

    public function __construct(
        private readonly PetCompare $petCompare,
        private readonly DistanceCalc $distanceCalc,
        private readonly RadiusCalc $radiusCalc,
        private readonly MatchAlerter $alerter,
        private readonly SighterMatchAlerts $sighterAlerts,
        private readonly EnginePhotoCheck $photoCheck,
    ) {}

    /**
     * @param  Carbon|null  $skipComparedSince  pairs compared after this moment are left alone
     * @return int alerts raised
     */
    public function scanLostPet(LostPet $lostPet, int $defaultRadius = self::DEFAULT_RADIUS, int $margin = 0, ?Carbon $skipComparedSince = null): int
    {
        if ($lostPet->status !== PostStatus::ACTIVE->value
            || $lostPet->petable === null
            || $lostPet->location?->lat === null) {
            return 0;
        }

        $radius = $this->radiusCalc->determine($lostPet, $defaultRadius);

        $seenPets = $this->seenPetsAround($lostPet, $radius, $margin)->get();

        if ($seenPets->isEmpty()) {
            return 0;
        }

        $recentlyComparedIds = $skipComparedSince === null
            ? collect()
            : PetSightseeing::where('lost_pet_id', $lostPet->id)
                ->where('updated_at', '>=', $skipComparedSince)
                ->pluck('seen_pet_id')
                ->flip();

        $rows = $seenPets
            ->reject(fn (SeenPet $seenPet): bool => $recentlyComparedIds->has($seenPet->id))
            ->map(fn (SeenPet $seenPet): array => $this->scoreRow($lostPet, $seenPet, $radius))
            ->values();

        $this->upsert($rows->all());

        return $this->review(
            PetSightseeing::where('lost_pet_id', $lostPet->id)
                ->whereIn('seen_pet_id', $rows->pluck('seen_pet_id'))
        );
    }

    /**
     * Score only the sightings inside the lost pet's current radius that were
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

        $rows = $this->seenPetsAround($lostPet, $radius)
            ->whereDoesntHave('comparisons', fn (Builder $query) => $query->where('lost_pet_id', $lostPet->id))
            ->get()
            ->map(fn (SeenPet $seenPet): array => $this->scoreRow($lostPet, $seenPet, $radius))
            ->values();

        if ($rows->isEmpty()) {
            return 0;
        }

        $this->upsert($rows->all());

        return $this->review(
            PetSightseeing::where('lost_pet_id', $lostPet->id)
                ->whereIn('seen_pet_id', $rows->pluck('seen_pet_id'))
        );
    }

    /**
     * @return Builder<SeenPet>
     */
    private function seenPetsAround(LostPet $lostPet, int $radius, int $margin = 0): Builder
    {
        $box = BoundingBox::around($lostPet->location->lat, $lostPet->location->lng, $radius);

        return SeenPet::where('species', $lostPet->species)
            ->whereIn('gender', [$lostPet->gender, 'U'])
            ->where('seen_at', '>=', $lostPet->lost_at->copy()->subDays($margin))
            ->whereHas('location', $box->constraint())
            ->whereHas('petable')
            ->with(['location', 'petable.tags'])
            ->where('status', PostStatus::ACTIVE->value);
    }

    /**
     * Score one new or changed sighting against every active lost pet whose
     * search radius reaches it.
     *
     * @return int alerts raised
     */
    public function scanSeenPet(SeenPet $seenPet): int
    {
        $seenPet->loadMissing(['location', 'petable.tags']);

        if ($seenPet->status !== PostStatus::ACTIVE->value
            || $seenPet->petable === null
            || $seenPet->location->lat === null) {
            return 0;
        }

        $outerBox = BoundingBox::around($seenPet->location->lat, $seenPet->location->lng, RadiusCalc::MAX_RADUIS);

        $lostPets = LostPet::where('species', $seenPet->species)
            ->when($seenPet->gender !== 'U', fn ($query) => $query->where('gender', $seenPet->gender))
            ->where('lost_at', '<=', $seenPet->seen_at)
            ->where('status', PostStatus::ACTIVE->value)
            ->whereHas('petable')
            ->whereHas('location', $outerBox->constraint())
            ->with(['location', 'petable.tags'])
            ->get();

        $rows = $lostPets
            ->map(function (LostPet $lostPet) use ($seenPet): ?array {
                $radius = $this->radiusCalc->determine($lostPet, self::DEFAULT_RADIUS);
                $row = $this->scoreRow($lostPet, $seenPet, $radius);

                return $row['distance_km'] !== null && $row['distance_km'] <= $radius ? $row : null;
            })
            ->filter()
            ->values();

        if ($rows->isEmpty()) {
            return 0;
        }

        $this->upsert($rows->all());

        return $this->review(
            PetSightseeing::where('seen_pet_id', $seenPet->id)
                ->whereIn('lost_pet_id', $rows->pluck('lost_pet_id'))
        );
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     */
    private function upsert(array $rows): void
    {
        foreach (array_chunk($rows, self::UPSERT_CHUNK_SIZE) as $chunk) {
            PetSightseeing::upsert(
                array_map(fn (array $row): array => Arr::except($row, 'distance_km'), $chunk),
                ['lost_pet_id', 'seen_pet_id'],
                ['score', 'match', 'version', 'distance', 'updated_at']
            );
        }
    }

    /**
     * @param  Builder<PetSightseeing>  $pairs
     */
    private function review(Builder $pairs): int
    {
        /** @var Collection<int, PetSightseeing> $plausible */
        $plausible = $pairs
            ->where('match', '>=', $this->alerter->escalationFloor())
            ->with(['seenPet', 'counterpartPhotoSimilarities'])
            ->get();

        $alerts = 0;

        foreach ($plausible as $pair) {
            if ($this->alerter->evaluate($pair)) {
                $alerts++;
            }

            $this->sighterAlerts->evaluate($pair);

            $this->photoCheck->requestFor($pair);
        }

        return $alerts;
    }

    /**
     * @return array<string, mixed>
     */
    private function scoreRow(LostPet $lostPet, SeenPet $seenPet, int $radius): array
    {
        try {
            $distance = $this->distanceCalc->calculate(
                $lostPet->location->lat,
                $lostPet->location->lng,
                $seenPet->location->lat,
                $seenPet->location->lng
            );
        } catch (Exception $e) {
            logger()->error('Distance Error: '.$e->getMessage());
            $distance = null;
        }

        try {
            $score = $this->petCompare->getScore($lostPet->petable, $seenPet->petable, $distance, $radius);
            $matchPercentage = $this->petCompare->getMatchPercentage($score);
        } catch (Exception $e) {
            logger()->error('Comparison Error: '.$e->getMessage());
            $score = 0;
            $matchPercentage = 0;
        }

        return [
            'lost_pet_id' => $lostPet->id,
            'seen_pet_id' => $seenPet->id,
            'score' => $score,
            'match' => $matchPercentage,
            'version' => $this->petCompare->getVersion(),
            'distance' => intval($distance),
            'distance_km' => $distance,
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
        ];
    }
}
