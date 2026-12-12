<?php

namespace App\Listeners;

use App\Enums\NotificationType;
use App\Events\NewCommentCreated;
use App\Models\SeenPet;
use App\Models\User;
use App\Services\Notifications\UserNotifier;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Alerts the family running a published pet (holder and co-managers) when
 * somebody comments on it. Whoever wrote the comment is skipped.
 */
class NotifyUserOfComment implements ShouldQueue
{
    public function __construct(private readonly UserNotifier $notifier) {}

    public function handle(NewCommentCreated $event): void
    {
        $post = $event->pet->getCasePost();

        if ($post === null) {
            return;
        }

        $managers = $post instanceof SeenPet
            ? collect([$post->user])->filter()
            : $post->managers();

        $commenter = $event->comment->commentator()->first();

        foreach ($managers as $manager) {
            if ($commenter instanceof User && $commenter->is($manager)) {
                continue;
            }

            $this->notify($manager, $event);
        }
    }

    private function notify(User $manager, NewCommentCreated $event): void
    {
        $this->notifier->send(
            $manager,
            NotificationType::PostComment,
            'Nuevo comentario en '.$event->pet->name,
            str($event->comment->comment)->limit(120)->value(),
            route('pet.profile', $event->pet),
        );
    }
}
