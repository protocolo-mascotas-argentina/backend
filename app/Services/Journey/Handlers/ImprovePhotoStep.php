<?php

namespace App\Services\Journey\Handlers;

use App\Contracts\JourneyStepHandler;
use App\Models\JourneyProgress;
use App\Models\JourneyStep;

/**
 * "Revisá la foto del aviso". Only worth asking when moderation flagged the
 * photo as unusable; a case with a healthy photo has nothing to do here, so the
 * step reports itself satisfied and never reaches the family.
 */
class ImprovePhotoStep implements JourneyStepHandler
{
    public function ctaUrl(JourneyProgress $progress, JourneyStep $step): ?string
    {
        if ($progress->pet === null) {
            return null;
        }

        return route('pet.followup', $progress->pet);
    }

    public function isSatisfied(JourneyProgress $progress, JourneyStep $step): bool
    {
        $pet = $progress->pet;

        return $pet !== null && ! $pet->hasInvalidPhoto();
    }
}
