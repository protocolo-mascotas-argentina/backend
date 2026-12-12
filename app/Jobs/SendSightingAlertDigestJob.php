<?php

namespace App\Jobs;

use App\Models\LostPet;
use App\Services\Comparison\SightingAlertMailer;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * The bundled follow-up email for sightings that arrived while the owner's
 * throttle window was open. One per lost post at a time.
 */
class SendSightingAlertDigestJob implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $uniqueFor = 3600;

    public function __construct(public LostPet $lostPet) {}

    public function uniqueId(): string
    {
        return (string) $this->lostPet->getKey();
    }

    public function handle(SightingAlertMailer $mailer): void
    {
        $mailer->sendPending($this->lostPet);
    }
}
