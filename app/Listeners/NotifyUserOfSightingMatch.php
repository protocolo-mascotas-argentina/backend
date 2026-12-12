<?php

namespace App\Listeners;

use App\Enums\NotificationType;
use App\Events\PetSightingMatchDetected;
use App\Models\PetSightseeing;
use App\Models\User;
use App\Services\Notifications\UserNotifier;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Tells the lost pet's family (holder and co-managers), in-app, that someone just saw an animal like
 * theirs. The person who reported the sighting is deliberately left out.
 */
class NotifyUserOfSightingMatch implements ShouldQueue
{
    public function __construct(private readonly UserNotifier $notifier) {}

    public function handle(PetSightingMatchDetected $event): void
    {
        $sighting = $event->petSightseeing;
        foreach ($sighting->lostPet?->managers() ?? [] as $manager) {
            $this->notify($manager, $sighting);
        }
    }

    private function notify(User $manager, PetSightseeing $sighting): void
    {
        $this->notifier->send(
            $manager,
            NotificationType::SightingMatchDetected,
            'Vieron una mascota parecida a la tuya',
            $sighting->isPhotoEscalated()
                ? 'Las fotos se parecen mucho, aunque algunos datos difieren. Revisalo cuanto antes.'
                : 'Es un avistaje reciente: revisalo cuanto antes, puede seguir cerca.',
            route('pet.sightseeings.show', $sighting->id),
        );
    }
}
