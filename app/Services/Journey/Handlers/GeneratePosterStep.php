<?php

namespace App\Services\Journey\Handlers;

use App\Contracts\JourneyStepHandler;
use App\Models\JourneyProgress;
use App\Models\JourneyStep;

/**
 * "Generá el cartel de tu mascota". Satisfied as soon as the case has a poster
 * in its media library, whichever way it got there — the poster studio, the AI
 * job, or a moderator uploading one.
 */
class GeneratePosterStep implements JourneyStepHandler
{
    public function ctaUrl(JourneyProgress $progress, JourneyStep $step): ?string
    {
        if ($progress->pet === null) {
            return null;
        }

        return route('pet.followup', $progress->pet).'#cartel';
    }

    public function isSatisfied(JourneyProgress $progress, JourneyStep $step): bool
    {
        return $progress->pet?->getMedia('posters')->isNotEmpty() === true;
    }
}
