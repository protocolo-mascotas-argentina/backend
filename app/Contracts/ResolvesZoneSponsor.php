<?php

namespace App\Contracts;

use App\Models\Zone;
use App\Services\Sponsors\SponsorPlacementView;

interface ResolvesZoneSponsor
{
    /**
     * The sponsor to display for a zone and placement, or null when there is
     * no eligible inventory. Implementations must never throw: a sponsorship
     * failure can never take a public page down with it.
     */
    public function resolve(Zone $zone, string $placementCode): ?SponsorPlacementView;
}
