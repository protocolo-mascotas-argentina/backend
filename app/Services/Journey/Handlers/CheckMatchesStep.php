<?php

namespace App\Services\Journey\Handlers;

use App\Contracts\JourneyStepHandler;
use App\Models\FoundPet;
use App\Models\JourneyProgress;
use App\Models\JourneyStep;
use App\Models\LostPet;

/**
 * "Revisá las coincidencias sugeridas". Opening the map leaves no trace we can
 * trust, so this step is ticked by hand; the handler only resolves the link,
 * which points at the other side of the case: a family compares against the
 * pets that were found, a transit against the ones being searched.
 */
class CheckMatchesStep implements JourneyStepHandler
{
    public function ctaUrl(JourneyProgress $progress, JourneyStep $step): ?string
    {
        $post = $progress->pet?->getCasePost();

        return match (true) {
            $post instanceof LostPet => route('similar-found.index', $post),
            $post instanceof FoundPet => route('similar-lost.index', $post),
            default => null,
        };
    }

    public function isSatisfied(JourneyProgress $progress, JourneyStep $step): bool
    {
        return false;
    }
}
