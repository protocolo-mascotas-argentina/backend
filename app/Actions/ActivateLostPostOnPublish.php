<?php

namespace App\Actions;

use App\Events\LostPostActivated;
use App\Models\LostPet;
use App\Utils\Enums\PostStatus;

/**
 * Puts a freshly processed lost pet post live. Publishing is free.
 *
 * Idempotent, so reprocessing a submission never reactivates a post that was
 * already published.
 */
class ActivateLostPostOnPublish
{
    /**
     * A lost post is live for two weeks before it needs renewing.
     */
    public const VISIBLE_DAYS = 14;

    public function execute(LostPet $post): void
    {
        if ($post->published_at !== null) {
            return;
        }

        $post->registerHeartbeat(6);
        $post->published_at = now();
        $post->status = PostStatus::ACTIVE->value;
        $post->expires_at = now()->addDays(self::VISIBLE_DAYS);
        $post->expiry_reminder_sent_at = null;
        $post->search_reminder_sent_at = now();
        $post->save();

        LostPostActivated::dispatch($post, 'free');
    }
}
