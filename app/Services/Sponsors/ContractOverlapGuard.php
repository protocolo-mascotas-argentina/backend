<?php

namespace App\Services\Sponsors;

use App\Models\SponsorContract;
use App\Utils\Enums\SponsorContractStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Two live contracts for the same sponsor, zone and placement compete with
 * themselves. They are rejected unless an administrator records why the overlap
 * is intentional.
 */
class ContractOverlapGuard
{
    /**
     * @param  array<int, int>  $zoneIds
     * @param  array<int, string>  $placementCodes
     * @return Collection<int, SponsorContract>
     */
    public function conflicts(SponsorContract $contract, array $zoneIds, array $placementCodes): Collection
    {
        if ($zoneIds === [] || $placementCodes === []) {
            return collect();
        }

        return SponsorContract::query()
            ->where('sponsor_id', $contract->sponsor_id)
            ->when($contract->exists, fn (Builder $query) => $query->whereKeyNot($contract->getKey()))
            ->whereIn('status', [
                SponsorContractStatus::Draft,
                SponsorContractStatus::Scheduled,
                SponsorContractStatus::Active,
                SponsorContractStatus::Suspended,
            ])
            ->where('starts_at', '<', $contract->ends_at)
            ->where('ends_at', '>', $contract->starts_at)
            ->whereHas('zones', fn (Builder $query) => $query->whereIn('zones.id', $zoneIds))
            ->whereHas('placements', fn (Builder $query) => $query->whereIn('placement_code', $placementCodes))
            ->with(['zones', 'placements'])
            ->get();
    }
}
