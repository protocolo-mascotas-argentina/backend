<?php

namespace App\Services\Journey;

use App\Models\JourneyProgress;
use App\Models\JourneyStepState;
use App\Models\Pet;

/**
 * Wipes the journey of a case for good.
 *
 * The delete is a hard one on purpose: `journey_progresses.pet_id` is a plain
 * unique index, so a soft deleted row would sit in the way of every later
 * rebuild, and {@see BuildJourney} looks at trashed states when it decides what
 * is missing, so soft deleted steps would never come back either.
 */
class DestroyJourney
{
    public function handle(Pet $pet): bool
    {
        $progress = JourneyProgress::withTrashed()
            ->where('pet_id', $pet->id)
            ->first();

        if ($progress === null) {
            return false;
        }

        JourneyStepState::withTrashed()
            ->where('journey_progress_id', $progress->id)
            ->forceDelete();

        $progress->forceDelete();

        $pet->unsetRelation('journeyProgress');

        return true;
    }
}
