<?php

namespace App\Jobs;

use App\Models\InstagramPost;
use App\Services\Instagram\InstagramReunionComments;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Leaves the "volvió a casa" comment on one of our posts. Never retried: a
 * timeout after Meta took the comment would post it twice.
 */
class SendInstagramReunionCommentJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public int $timeout = 60;

    public function __construct(public InstagramPost $instagramPost) {}

    public function handle(InstagramReunionComments $comments): void
    {
        $comments->send($this->instagramPost->fresh() ?? $this->instagramPost);
    }
}
