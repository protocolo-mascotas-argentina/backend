<?php

namespace App\Listeners;

use App\Enums\NotificationType;
use App\Events\ReunitedPetSubmitted;
use App\Models\User;
use App\Services\Notifications\UserNotifier;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Collection;
use Spatie\Permission\Exceptions\PermissionDoesNotExist;

/**
 * Rings the bell of everyone who works the reunion queue as soon as a report
 * lands there. Reports applied on the spot need no review, so they stay silent.
 */
class NotifyModeratorsOfPendingReunion implements ShouldQueue
{
    public function __construct(private readonly UserNotifier $notifier) {}

    public function handle(ReunitedPetSubmitted $event): void
    {
        if (! $event->pendingApproval) {
            return;
        }

        $name = $event->pet->name ?: 'Una mascota';
        $reference = $event->pet->referenceCompact();

        foreach ($this->moderators() as $moderator) {
            $this->notifier->send(
                $moderator,
                NotificationType::ModerationQueue,
                'Reencuentro pendiente de aprobación',
                "{$name} ({$reference}) fue reportada como reencontrada. Falta verificar y aprobar el reporte.",
                route('admin.reunited.index'),
            );
        }
    }

    /**
     * Whoever may work the reunion queue, however the permission was granted.
     *
     * @return Collection<int, User>
     */
    private function moderators(): Collection
    {
        try {
            return User::query()->permission('view reunited')->get();
        } catch (PermissionDoesNotExist) {
            return collect();
        }
    }
}
