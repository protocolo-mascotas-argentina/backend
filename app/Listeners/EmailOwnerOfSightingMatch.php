<?php

namespace App\Listeners;

use App\Events\PetSightingMatchDetected;
use App\Services\Comparison\SightingAlertMailer;
use Illuminate\Contracts\Queue\ShouldQueue;

class EmailOwnerOfSightingMatch implements ShouldQueue
{
    public function __construct(private readonly SightingAlertMailer $mailer) {}

    public function handle(PetSightingMatchDetected $event): void
    {
        $this->mailer->queue($event->petSightseeing);
    }
}
