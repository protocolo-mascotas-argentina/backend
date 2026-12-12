<?php

namespace App\Events;

use App\Models\PetSightseeing;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Fired once per lost vs seen pair, the first time a fresh sighting qualifies
 * as a possible match. Sightings go stale within hours, so listeners alert the
 * lost pet's owner and the team right away.
 */
class PetSightingMatchDetected
{
    use Dispatchable, SerializesModels;

    public function __construct(public PetSightseeing $petSightseeing) {}
}
