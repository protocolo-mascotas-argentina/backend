<?php

namespace App\Services\Sponsors;

use App\Models\SponsorContract;
use App\Models\SponsorCreative;
use App\Models\Zone;

/**
 * Everything a public sponsor card is allowed to know. Contact data, agreed
 * amounts, internal notes and the raw destination url stay on the server: the
 * card only carries opaque identifiers for the redirect route.
 */
class SponsorPlacementView
{
    public function __construct(
        public readonly int $sponsorId,
        public readonly string $sponsorSlug,
        public readonly string $sponsorName,
        public readonly string $categoryLabel,
        public readonly ?string $description,
        public readonly string $message,
        public readonly ?string $logoUrl,
        public readonly int $contractId,
        public readonly int $zoneId,
        public readonly string $zoneName,
        public readonly string $placementCode,
    ) {}

    public static function make(SponsorContract $contract, SponsorCreative $creative, Zone $zone, string $placementCode): self
    {
        $sponsor = $contract->sponsor;

        return new self(
            sponsorId: $sponsor->id,
            sponsorSlug: $sponsor->slug,
            sponsorName: $sponsor->name,
            categoryLabel: $sponsor->category->label(),
            description: $sponsor->description,
            message: $creative->message,
            logoUrl: $creative->logoUrl(),
            contractId: $contract->id,
            zoneId: $zone->id,
            zoneName: $zone->name,
            placementCode: $placementCode,
        );
    }

    /**
     * Internal redirect. The destination is never part of the public markup.
     */
    public function ctaUrl(): string
    {
        return route('sponsors.out', [
            'sponsor' => $this->sponsorSlug,
            'contract' => $this->contractId,
            'zone' => $this->zoneId,
            'placement' => $this->placementCode,
        ]);
    }

    public function logoAlt(): string
    {
        return __('sponsors.public.logo_alt', ['sponsor' => $this->sponsorName]);
    }
}
