<?php

namespace App\Listeners;

use App\Enums\NotificationType;
use App\Events\NewCommentCreated;
use App\Mail\NewCommentEmail;
use App\Models\User;
use App\Services\Notifications\NotificationPreferences;
use App\Services\Posts\ResolvePostRecipient;
use Exception;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;

/**
 * Emails the person behind a post when somebody comments on it. Guest posts are
 * reached through the contact loaded on the form, since they have no account to
 * light the bell for. A busy post only mails once per window: the rest of the
 * comments still arrive as bell notifications.
 */
class EmailPostOwnerOfComment implements ShouldQueue
{
    public function __construct(
        private readonly ResolvePostRecipient $resolver,
        private readonly NotificationPreferences $preferences,
    ) {}

    public function handle(NewCommentCreated $event): void
    {
        $post = $event->pet->getCasePost();
        $recipient = $this->resolver->handle($post);

        if ($recipient === null) {
            return;
        }

        $commenter = $event->comment->commentator()->first();

        if ($commenter instanceof User && (int) $commenter->getKey() === $recipient['user_id']) {
            return;
        }

        if (! $this->wantsEmail($recipient['user_id'])) {
            return;
        }

        if (! $this->claimThrottleSlot($post->getMorphClass(), (int) $post->getKey(), $recipient['email'])) {
            return;
        }

        try {
            Mail::to($recipient['email'])->send(
                new NewCommentEmail($event->comment, $event->pet, $recipient['name'])
            );
        } catch (Exception $e) {
            logger()->error('Could not deliver comment email to post owner: '.$e->getMessage());
        }
    }

    /**
     * Disabled means no notification at all; muted keeps the bell but silences
     * the inbox. Guests have no preferences, so they always get the mail.
     */
    private function wantsEmail(?int $userId): bool
    {
        if ($userId === null) {
            return true;
        }

        $user = User::find($userId);

        if (! $user instanceof User) {
            return false;
        }

        return $this->preferences->allows($user, NotificationType::PostComment)
            && ! $this->preferences->isMuted($user, NotificationType::PostComment);
    }

    /**
     * Reserves the window for this post and recipient. Returns false when a
     * mail already went out inside it.
     */
    private function claimThrottleSlot(string $postType, int $postId, string $email): bool
    {
        $hours = (int) config('comments.owner_email_throttle_hours', 6);

        if ($hours <= 0) {
            return true;
        }

        $key = 'comment-owner-email:'.md5($postType.':'.$postId.':'.$email);

        return Cache::add($key, true, now()->addHours($hours));
    }
}
