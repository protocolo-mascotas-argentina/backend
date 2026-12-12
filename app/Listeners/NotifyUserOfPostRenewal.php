<?php

namespace App\Listeners;

use App\Enums\NotificationType;
use App\Events\PostRenewed;
use App\Models\User;
use App\Services\Notifications\UserNotifier;
use Illuminate\Contracts\Queue\ShouldQueue;

class NotifyUserOfPostRenewal implements ShouldQueue
{
    public function __construct(private readonly UserNotifier $notifier) {}

    public function handle(PostRenewed $event): void
    {
        if (! $event->user instanceof User) {
            return;
        }

        $this->notifier->send(
            $event->user,
            NotificationType::PostLifecycle,
            'Renovamos tu publicación',
            $event->pet !== null
                ? "La publicación de {$event->pet->name} vuelve a estar activa."
                : 'Tu publicación vuelve a estar activa.',
            $event->pet !== null ? route('pet.profile', $event->pet) : null,
        );
    }
}
