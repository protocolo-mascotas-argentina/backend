<?php

namespace App\Services\Sponsors;

use App\Contracts\ResolvesZoneSponsor;
use App\Models\SponsorContract;
use App\Models\SponsorRotationState;
use App\Models\Zone;
use Illuminate\Database\Eloquent\Collection;
use Throwable;

/**
 * Picks the sponsor to show for a zone and placement.
 *
 * Selection is deterministic and fair: the sponsor that has waited longest in
 * this exact zone and placement goes first, ties are broken at random. Neither
 * the package price nor the click-through rate is an input.
 */
class SponsorSelector implements ResolvesZoneSponsor
{
    public function __construct(
        private SponsorEligibility $eligibility,
        private SponsorCache $cache,
        private PlacementCatalog $catalog,
        private SponsorMetrics $metrics,
    ) {}

    public function resolve(Zone $zone, string $placementCode): ?SponsorPlacementView
    {
        try {
            return $this->select($zone, $placementCode);
        } catch (Throwable $exception) {
            report($exception);

            return null;
        }
    }

    private function select(Zone $zone, string $placementCode): ?SponsorPlacementView
    {
        if (! $this->catalog->exists($placementCode) || ! $zone->is_active) {
            return null;
        }

        $candidateIds = $this->cache->candidates(
            $zone->id,
            $placementCode,
            fn (): array => $this->eligibility->candidateIds($zone->id, $placementCode)
        );

        if ($candidateIds === []) {
            return null;
        }

        // The cache only narrows the field. Status and dates are re-checked
        // here so a stale entry cannot outlive a suspension or an end date.
        $contracts = $this->eligibility->query($zone->id, $placementCode)
            ->whereKey($candidateIds)
            ->with(['sponsor', 'creatives' => fn ($query) => $query->approved()->latest('approved_at')])
            ->get();

        $contract = $this->pick($contracts, $zone, $placementCode);

        if ($contract === null) {
            return null;
        }

        $creative = $contract->creatives->first();

        if ($creative === null) {
            return null;
        }

        $this->markServed($contract, $zone, $placementCode);

        $view = SponsorPlacementView::make($contract, $creative, $zone, $placementCode);

        $this->metrics->recordImpression($view);

        return $view;
    }

    /**
     * @param  Collection<int, SponsorContract>  $contracts
     */
    private function pick(Collection $contracts, Zone $zone, string $placementCode): ?SponsorContract
    {
        if ($contracts->isEmpty()) {
            return null;
        }

        $states = SponsorRotationState::query()
            ->where('zone_id', $zone->id)
            ->where('placement_code', $placementCode)
            ->whereIn('sponsor_id', $contracts->pluck('sponsor_id')->unique()->all())
            ->get()
            ->keyBy('sponsor_id');

        // Longest wait first. Serve counts break same-second ties so a burst of
        // requests still spreads evenly; a genuine tie falls back to the
        // shuffle above.
        return $contracts
            ->shuffle()
            ->sortBy(function (SponsorContract $contract) use ($states): string {
                $state = $states->get($contract->sponsor_id);

                return sprintf(
                    '%011d-%011d',
                    $state?->last_served_at?->getTimestamp() ?? 0,
                    $state?->served_count ?? 0
                );
            })
            ->first();
    }

    private function markServed(SponsorContract $contract, Zone $zone, string $placementCode): void
    {
        $state = SponsorRotationState::query()->firstOrNew([
            'sponsor_id' => $contract->sponsor_id,
            'zone_id' => $zone->id,
            'placement_code' => $placementCode,
        ]);

        $state->last_served_at = now();
        $state->served_count = ($state->served_count ?? 0) + 1;
        $state->save();
    }
}
