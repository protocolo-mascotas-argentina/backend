<?php

namespace App\Listeners;

use App\Enums\NotificationType;
use App\Events\PostCheckinAnswered;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\User;
use App\Services\Gatherings\GatheringCaseNotifier;
use App\Services\Notifications\UserNotifier;
use App\Utils\Enums\PostCheckinAnswer;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Collection;
use Spatie\Permission\Exceptions\PermissionDoesNotExist;

/**
 * Bell copy of a "¿seguís buscando?" answer: the team that works check-ins,
 * the rest of the family running the post and the admins of the gatherings
 * helping with it. Each person is told once, the one who answered never.
 * The free-text note stays on the board: it may carry contact details.
 */
class NotifyCheckinAnswerInApp implements ShouldQueue
{
    public function __construct(
        private readonly UserNotifier $notifier,
        private readonly GatheringCaseNotifier $gatherings,
    ) {}

    public function handle(PostCheckinAnswered $event): void
    {
        $checkin = $event->checkin;
        $post = $checkin->post;
        $name = $post instanceof LostPet || $post instanceof FoundPet ? GatheringCaseNotifier::petName($post) : 'la mascota';
        $reference = $checkin->pet?->reference();
        $subject = $reference !== null ? "{$name} ({$reference})" : $name;
        $body = "{$subject}: {$event->answer->label()}.";
        $title = $this->title($event->answer);

        $told = $checkin->user_id !== null ? [$checkin->user_id] : [];

        foreach ($this->staff()->reject(fn (User $user): bool => in_array($user->id, $told, true)) as $moderator) {
            $this->notifier->send($moderator, NotificationType::ModerationQueue, 'Respuesta de chequeo de estado', $body, route('admin.checkins.index'));
            $told[] = $moderator->id;
        }

        if (! ($post instanceof LostPet || $post instanceof FoundPet)) {
            return;
        }

        foreach ($post->managers()->reject(fn (User $user): bool => in_array($user->id, $told, true)) as $manager) {
            $this->notifier->send($manager, NotificationType::PostLifecycle, $title, $body, route('pet.profile', $post->petable_id));
            $told[] = $manager->id;
        }

        $this->gatherings->notify($post, $title, $body, $told);
    }

    private function title(PostCheckinAnswer $answer): string
    {
        return $answer->keepsCaseOpen()
            ? 'La familia confirmó que sigue buscando'
            : 'La familia respondió el chequeo de estado';
    }

    /**
     * @return Collection<int, User>
     */
    private function staff(): Collection
    {
        try {
            return User::query()->permission('manage posts')->get();
        } catch (PermissionDoesNotExist) {
            return collect();
        }
    }
}
