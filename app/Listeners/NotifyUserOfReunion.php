<?php

namespace App\Listeners;

use App\Enums\NotificationType;
use App\Events\PetReunited;
use App\Models\User;
use App\Services\Notifications\UserNotifier;
use Illuminate\Contracts\Queue\ShouldQueue;

class NotifyUserOfReunion implements ShouldQueue
{
    public function __construct(private readonly UserNotifier $notifier) {}

    public function handle(PetReunited $event): void
    {
        if (! $event->user instanceof User) {
            return;
        }

        $this->notifier->send(
            $event->user,
            NotificationType::PostLifecycle,
            '¡Reencuentro confirmado!',
            $event->pet !== null
                ? "Cerramos las publicaciones de {$event->pet->name}. Gracias por contarnos."
                : 'Cerramos las publicaciones asociadas al reencuentro.',
            $event->pet !== null ? route('pet.profile', $event->pet) : null,
        );
    }
}
