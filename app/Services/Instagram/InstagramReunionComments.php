<?php

namespace App\Services\Instagram;

use App\Enums\InstagramPostStatus;
use App\Jobs\SendInstagramReunionCommentJob;
use App\Models\InstagramPost;
use App\Models\Pet;
use Illuminate\Support\Collection;
use Throwable;

/**
 * Tells our followers a case they saw on Instagram ended well: one comment
 * per published post of a reunited pet, written by {@see InstagramCaption}.
 *
 * Each post is commented on once. Queueing stamps the row first, so a
 * reunion announced twice does not comment twice, and the job never retries
 * (a timeout after Meta took the comment would post it again); a failure is
 * written on the row for a person to retry from the console.
 */
class InstagramReunionComments
{
    public function __construct(
        private InstagramPublisher $publisher,
        private InstagramCaption $caption,
    ) {}

    /**
     * Queue the comment on every published post of these pets not yet commented on.
     *
     * @param  iterable<int>  $petIds
     * @return int how many comments were queued
     */
    public function queueFor(iterable $petIds): int
    {
        if (! $this->publisher->isConfigured()) {
            return 0;
        }

        $queued = 0;

        foreach ($this->commentable(array_values(array_unique([...$petIds]))) as $instagramPost) {
            $claimed = InstagramPost::query()
                ->whereKey($instagramPost->id)
                ->whereNull('reunion_comment_queued_at')
                ->update(['reunion_comment_queued_at' => now()]);

            if ($claimed === 1) {
                SendInstagramReunionCommentJob::dispatch($instagramPost);
                $queued++;
            }
        }

        return $queued;
    }

    /**
     * Send the comment now. Returns false and keeps the error when Meta refuses.
     */
    public function send(InstagramPost $instagramPost): bool
    {
        if ($instagramPost->reunion_comment_id !== null || $instagramPost->media_id === null) {
            return $instagramPost->reunion_comment_id !== null;
        }

        $pet = $instagramPost->pet;

        try {
            $commentId = $this->publisher->comment($instagramPost->media_id, $this->caption->reunionComment($pet));
        } catch (Throwable $exception) {
            $instagramPost->update(['reunion_comment_error' => $exception->getMessage()]);
            logger()->warning("Instagram reunion comment failed: {$exception->getMessage()}", ['instagram_post' => $instagramPost->id]);

            return false;
        }

        $instagramPost->update([
            'reunion_comment_queued_at' => $instagramPost->reunion_comment_queued_at ?? now(),
            'reunion_comment_id' => $commentId,
            'reunion_comment_error' => null,
            'reunion_commented_at' => now(),
        ]);

        activity()
            ->performedOn($pet)
            ->withProperties(['instagram_post_id' => $instagramPost->id, 'comment_id' => $commentId])
            ->log('Comentó el reencuentro en Instagram');

        return true;
    }

    /**
     * Published posts of these pets still waiting for their comment. Posts
     * made in test mode are skipped once real publishing is on.
     *
     * @param  list<int>  $petIds
     * @return Collection<int, InstagramPost>
     */
    public function commentable(array $petIds, bool $includeQueued = false): Collection
    {
        if ($petIds === []) {
            return collect();
        }

        return InstagramPost::query()
            ->with('pet')
            ->whereIn('pet_id', $petIds)
            ->where('status', InstagramPostStatus::Published)
            ->whereNotNull('media_id')
            ->whereNull('reunion_comment_id')
            ->when(! $includeQueued, fn ($query) => $query->whereNull('reunion_comment_queued_at'))
            ->when(! $this->publisher->isDryRun(), fn ($query) => $query->where('media_id', 'not like', 'dry-run-%'))
            ->oldest('id')
            ->get();
    }

    /**
     * Posts of a pet that a person may retry by hand: not yet commented on,
     * whether they never went out or failed.
     *
     * @return Collection<int, InstagramPost>
     */
    public function retryable(Pet $pet): Collection
    {
        return $this->commentable([$pet->id], includeQueued: true);
    }
}
