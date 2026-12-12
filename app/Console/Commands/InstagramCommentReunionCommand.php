<?php

namespace App\Console\Commands;

use App\Services\Instagram\InstagramPetPublishing;
use App\Services\Instagram\InstagramReunionComments;
use App\Utils\Enums\PostStatus;
use Illuminate\Console\Command;

class InstagramCommentReunionCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'app:instagram-comment-reunion
                            {reference : MMN of a case we published on Instagram}
                            {--force : Comment even if the post is not marked reunited}';

    /**
     * @var string
     */
    protected $description = 'Leave the "volvió a casa" comment on our Instagram posts of a reunited case (retry or backfill)';

    public function handle(InstagramPetPublishing $publishing, InstagramReunionComments $comments): int
    {
        $post = $publishing->find((string) $this->argument('reference'));

        if ($post === null) {
            $this->error('No case with that reference.');

            return self::FAILURE;
        }

        $pet = $post->petable;

        if ($post->status !== PostStatus::REUNITED->value && ! $this->option('force')) {
            $this->error('The case is not marked reunited. Use --force to comment anyway.');

            return self::FAILURE;
        }

        $pending = $comments->retryable($pet);

        if ($pending->isEmpty()) {
            $this->info('Nothing to comment: no published post of this case is waiting for its comment.');

            return self::SUCCESS;
        }

        $failed = false;

        foreach ($pending as $instagramPost) {
            if ($comments->send($instagramPost)) {
                $this->info("Commented on {$instagramPost->permalink} (comment id {$instagramPost->reunion_comment_id})");
            } else {
                $this->error("Could not comment on {$instagramPost->permalink}: {$instagramPost->reunion_comment_error}");
                $failed = true;
            }
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
