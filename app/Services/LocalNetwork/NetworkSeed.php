<?php

namespace App\Services\LocalNetwork;

use App\Models\FoundPet;
use App\Models\LocalNetwork;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\Zone;

/**
 * Everything a network needs to exist, worked out from a single case so the
 * person creating it only has to confirm.
 */
final readonly class NetworkSeed
{
    public function __construct(
        public Pet $pet,
        public LostPet|FoundPet $post,
        public Location $location,
        public ?Zone $zone,
        public string $name,
        public string $areaLabel,
        public float $lat,
        public float $lng,
        public int $radiusKm,
        public ?LocalNetwork $coveringNetwork,
    ) {}

    public function isLost(): bool
    {
        return $this->post instanceof LostPet;
    }

    public function ownerId(): ?int
    {
        return $this->post->user_id;
    }
}
