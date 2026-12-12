<?php

namespace App\Services\ContactUnlock;

use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\PetComparison;
use App\Models\PetSightseeing;
use App\Models\SeenPet;

/**
 * A matched pair seen from one side: the post the viewer runs and the post
 * whose contact details they would get.
 */
class ContactUnlockPair
{
    public function __construct(
        public readonly PetComparison|PetSightseeing $pair,
        public readonly LostPet|FoundPet $viewerPost,
        public readonly LostPet|FoundPet|SeenPet $targetPost,
    ) {}

    /**
     * Whether the other side may look back: sightings only ever go one way,
     * the people who saw a pet do not get the family's details.
     */
    public function isMutual(): bool
    {
        return $this->pair instanceof PetComparison;
    }
}
