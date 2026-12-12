<?php

namespace App\Services\Sponsors;

use App\Models\SponsorContract;
use App\Utils\Enums\SponsorContractStatus;
use App\Utils\Enums\SponsorCreativeStatus;
use App\Utils\Enums\SponsorStatus;
use App\Utils\Enums\SponsorVerificationStatus;
use Illuminate\Database\Eloquent\Builder;

/**
 * The single definition of "may this contract be shown right now".
 *
 * Every condition is expressed as a query constraint so the same rules apply to
 * cache warming, live selection and the redirect endpoint.
 */
class SponsorEligibility
{
    public function query(int $zoneId, string $placementCode): Builder
    {
        return SponsorContract::query()
            ->where('status', SponsorContractStatus::Active)
            ->withinPeriod()
            ->whereHas('sponsor', fn (Builder $query) => $query
                ->where('status', SponsorStatus::Active)
                ->where('verification_status', SponsorVerificationStatus::Verified)
                ->whereNotNull('verified_at')
            )
            ->whereHas('zones', fn (Builder $query) => $query
                ->where('zones.id', $zoneId)
                ->where('zones.is_active', true)
            )
            ->whereHas('placements', fn (Builder $query) => $query
                ->where('placement_code', $placementCode)
            )
            ->whereHas('creatives', fn (Builder $query) => $query
                ->where('status', SponsorCreativeStatus::Approved)
                ->whereNotNull('approved_at')
            );
    }

    /**
     * @return array<int, int>
     */
    public function candidateIds(int $zoneId, string $placementCode): array
    {
        return $this->query($zoneId, $placementCode)
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }
}
