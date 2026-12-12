<?php

namespace Tests\Feature\Sponsors\Concerns;

use App\Models\Sponsor;
use App\Models\SponsorContract;
use App\Models\SponsorCreative;
use App\Models\Zone;
use App\Services\Sponsors\PlacementCatalog;
use App\Utils\Enums\SponsorContractStatus;
use App\Utils\Enums\ZoneType;

trait BuildsSponsorships
{
    protected function zone(string $name = 'El Pato', ZoneType $type = ZoneType::Locality): Zone
    {
        return Zone::factory()->named($name)->ofType($type)->create();
    }

    /**
     * A complete, servable sponsorship: verified active sponsor, active
     * contract inside its period, one zone, one placement, one approved
     * creative.
     */
    protected function sponsorship(
        Zone $zone,
        string $placement = PlacementCatalog::REPORT_DETAIL_FOOTER,
        ?Sponsor $sponsor = null,
        array $contractAttributes = [],
    ): SponsorContract {
        $sponsor ??= Sponsor::factory()->servable()->create();

        $contract = SponsorContract::factory()->create(array_merge([
            'sponsor_id' => $sponsor->id,
            'status' => SponsorContractStatus::Active,
        ], $contractAttributes));

        $contract->zones()->attach($zone->id);
        $contract->placements()->create(['placement_code' => $placement]);

        SponsorCreative::factory()->approved()->create([
            'sponsor_id' => $sponsor->id,
            'contract_id' => $contract->id,
        ]);

        return $contract->fresh();
    }
}
