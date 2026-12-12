<?php

namespace App\Listeners;

use App\Enums\NotificationType;
use App\Events\PetMatchDetected;
use App\Services\Notifications\UserNotifier;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Tells both families (holders and co-managers), in-app, that the engine surfaced a possible match.
 */
class NotifyUserOfMatch implements ShouldQueue
{
    public function __construct(private readonly UserNotifier $notifier) {}

    public function handle(PetMatchDetected $event): void
    {
        $comparison = $event->petComparison;

        $recipients = collect($comparison->lostPet?->managers() ?? [])
            ->concat($comparison->foundPet?->managers() ?? [])
            ->unique('id');

        foreach ($recipients as $user) {
            $this->notifier->send(
                $user,
                NotificationType::MatchDetected,
                'Posible similitud para revisar',
                $comparison->isPhotoEscalated()
                    ? 'Las fotos se parecen mucho, aunque algunos datos difieren. Revisala y decinos si es tu mascota.'
                    : 'Revisá la comparación y decinos si se parece a tu mascota.',
                $comparison->url,
            );
        }
    }
}
