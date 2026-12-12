<?php

namespace App\Listeners;

use App\Events\PetReunited;
use App\Services\Instagram\InstagramReunionComments;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * A reunited case we had posted on Instagram gets a comment with the news.
 * Every pet of the reunion counts: the lost and the found post may be two
 * different pet records, and either may have been published.
 */
class CommentReunionOnInstagram implements ShouldQueue
{
    public function __construct(private readonly InstagramReunionComments $comments) {}

    public function handle(PetReunited $event): void
    {
        $petIds = collect($event->posts)
            ->map(fn ($post): int => (int) $post->petable_id)
            ->push($event->pet?->id)
            ->filter()
            ->map(fn ($id): int => (int) $id)
            ->all();

        $this->comments->queueFor($petIds);
    }
}
