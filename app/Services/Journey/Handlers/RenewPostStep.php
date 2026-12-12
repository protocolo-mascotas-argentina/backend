<?php

namespace App\Services\Journey\Handlers;

use App\Contracts\JourneyStepHandler;
use App\Models\FoundPet;
use App\Models\JourneyProgress;
use App\Models\JourneyStep;
use App\Models\LostPet;
use Illuminate\Support\Facades\URL;

/**
 * "Renová el aviso". The link is the same signed renewal route the reminder
 * digest already mails, and the step is satisfied while the post still has time
 * left, so a family that renewed early is never asked again.
 */
class RenewPostStep implements JourneyStepHandler
{
    public function ctaUrl(JourneyProgress $progress, JourneyStep $step): ?string
    {
        $post = $progress->pet?->getRenewablePostModel();

        if ($post === null) {
            return null;
        }

        return URL::temporarySignedRoute(
            $post instanceof LostPet ? 'lost-pet.renew' : 'found-pet.renew',
            now()->addDays(30),
            ['pet' => $post->petable_id]
        );
    }

    public function isSatisfied(JourneyProgress $progress, JourneyStep $step): bool
    {
        $post = $progress->pet?->getRenewablePostModel();

        if (! $post instanceof LostPet && ! $post instanceof FoundPet) {
            return false;
        }

        return $post->expires_at?->isFuture() === true;
    }
}
