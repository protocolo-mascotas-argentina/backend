<?php

namespace App\Services\Exchange\Inbound;

use App\Models\ExchangeInboundCase;
use App\Models\FoundPet;
use App\Models\Pet;
use App\Services\Comparison\CaseMatchSearch;
use App\Services\Process\Geo\BoundingBox;
use App\Services\Process\Geo\DistanceCalc;
use App\Services\Process\PetCompare\PetCompare;
use App\Settings\MatchingSettings;
use App\Utils\Enums\PostStatus;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;

/**
 * The finder may have posted the same animal on the partner's site and on
 * ours. A found post of ours close in place and time whose pet scores at least
 * the match threshold (on the traits the partner sent) flags the partner case for a moderator; nothing is merged
 * or refused on that alone.
 */
class InboundDuplicateFinder
{
    public function __construct(
        private PetCompare $compare,
        private DistanceCalc $distance,
        private MatchingSettings $settings,
    ) {}

    public function find(ExchangeInboundCase $inbound): ?FoundPet
    {
        $case = $inbound->caseDocument();
        $location = (array) $case['location'];
        $query = (new Pet)->forceFill(Arr::only(Arr::except($inbound->petDocument(), 'photos'), (new Pet)->getFillable()));
        $date = Carbon::parse($case['found_at']);
        $days = (int) config('biz.exchange.inbound.duplicate_days');
        $radius = (float) config('biz.exchange.inbound.duplicate_radius_km');

        $compare = $this->compare->skipping(CaseMatchSearch::missingCriteria($query));
        $best = null;
        $bestScore = $this->settings->matchThreshold;

        $candidates = FoundPet::query()
            ->where('status', PostStatus::ACTIVE->value)
            ->when($inbound->found_pet_id, fn (Builder $q) => $q->whereKeyNot($inbound->found_pet_id))
            ->where('species', $query->species)
            ->whereBetween('found_at', [$date->copy()->subDays($days)->startOfDay(), $date->copy()->addDays($days)->endOfDay()])
            ->whereHas('location', $this->near($location, $radius))
            ->with(['petable', 'location'])
            ->limit(200)
            ->get();

        foreach ($candidates as $candidate) {
            if (! $candidate->petable instanceof Pet) {
                continue;
            }

            $distance = isset($location['lat'], $location['lng']) && $candidate->location->lat !== null
                ? (float) $this->distance->calculate($location['lat'], $location['lng'], $candidate->location->lat, $candidate->location->lng)
                : null;

            if ($distance !== null && $distance > $radius) {
                continue;
            }

            $score = $compare->getMatchPercentage($compare->getScore($candidate->petable, $query));

            if ($score >= $bestScore) {
                $best = $candidate;
                $bestScore = $score;
            }
        }

        return $best;
    }

    /**
     * Within the radius when the partner sent coordinates; otherwise in the
     * same city.
     *
     * @param  array<string, mixed>  $location
     */
    private function near(array $location, float $radius): Closure
    {
        if (isset($location['lat'], $location['lng'])) {
            return BoundingBox::around((float) $location['lat'], (float) $location['lng'], $radius)->constraint();
        }

        return fn (Builder $query) => $query->where('state', $location['state'] ?? null)->where('city', $location['city'] ?? null);
    }
}
