<?php

namespace App\Listeners;

use App\Events\ReunitedPetSubmitted;
use App\Services\Reputation\ReputationLedger;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Brings a paw up to date right away when a reunion is submitted. Everything
 * else is picked up by the nightly rebuild.
 */
class RefreshReputationOnActivity implements ShouldQueue
{
    public function __construct(private readonly ReputationLedger $ledger) {}

    public function handle(ReunitedPetSubmitted $event): void
    {
        $userIds = [$event->pet->lostPet?->user_id, $event->pet->foundPet?->user_id, $event->pet->seenPet?->user_id];

        $userIds = array_values(array_unique(array_filter($userIds)));

        if ($userIds !== []) {
            $this->ledger->rebuild($userIds);
        }
    }
}
