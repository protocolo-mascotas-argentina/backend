<?php

namespace App\Listeners;

use App\Events\CancelVoted;
use App\Events\Voted;
use App\Models\PetComparison;
use App\Models\PetSightseeing;

/**
 * Keeps the cached votes_balance of the voted comparison or sighting exact the
 * moment a vote is cast, changed or withdrawn, so the full recount in
 * CalculateVotesBalancesJob is only a nightly safety net.
 */
class RefreshVotesBalance
{
    public function handle(Voted|CancelVoted $event): void
    {
        $votable = $event->vote->votable;

        if (! $votable instanceof PetComparison && ! $votable instanceof PetSightseeing) {
            return;
        }

        $votable->forceFill(['votes_balance' => $votable->votesBalance()])->saveQuietly();
    }
}
