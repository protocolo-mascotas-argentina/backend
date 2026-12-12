<?php

namespace App\Actions;

use App\Jobs\ScanComparisonsForPostJob;
use App\Jobs\ScanSightingsForPostJob;
use App\Models\Pet;

class RescanPetMatches
{
    /**
     * Queue targeted rescans of a pet's post against its counterparts after its
     * traits change, so a pair first scored with stale or null traits does not
     * wait on the weekly sweep. A lost post is crossed against both found and
     * seen posts; found and seen posts against lost ones.
     */
    public function execute(Pet $pet): void
    {
        $sightingsPost = $pet->seenPet ?? $pet->lostPet;

        if ($sightingsPost !== null) {
            ScanSightingsForPostJob::dispatch($sightingsPost);
        }

        $comparisonsPost = $pet->foundPet ?? $pet->lostPet;

        if ($comparisonsPost !== null) {
            ScanComparisonsForPostJob::dispatch($comparisonsPost);
        }
    }
}
