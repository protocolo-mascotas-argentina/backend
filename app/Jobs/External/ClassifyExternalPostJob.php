<?php

namespace App\Jobs\External;

use App\Models\ExternalPost;
use App\Services\External\ExternalPostClassifier;
use App\Utils\Enums\ExternalPostStatus;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Runs AI classification over an imported post's caption + comments, stashes the
 * result on the record, and either advances to processing (pet post) or marks it
 * skipped (not a pet post).
 */
class ClassifyExternalPostJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $externalPostId) {}

    public function handle(ExternalPostClassifier $classifier): void
    {
        $post = ExternalPost::find($this->externalPostId);

        if ($post === null) {
            return;
        }

        try {
            $classification = $classifier->classify($post);

            $raw = $post->raw ?? [];
            $raw['classification'] = $classification;
            $post->raw = $raw;
            $post->detected_type = null;
            $post->save();

            if (! ($classification['is_pet_post'] ?? false)) {
                $post->markStatus(ExternalPostStatus::Skipped, 'AI: no es un posteo de mascota');

                return;
            }

            $post->markStatus(ExternalPostStatus::Classified);

            ProcessExternalPostJob::dispatch($post->id);
        } catch (\Throwable $e) {
            Log::error("Failed classifying ExternalPost #{$post->id}: {$e->getMessage()}");
            $post->markStatus(ExternalPostStatus::Failed, $e->getMessage());
        }
    }
}
