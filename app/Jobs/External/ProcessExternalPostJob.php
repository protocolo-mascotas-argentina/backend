<?php

namespace App\Jobs\External;

use App\Models\ExternalPost;
use App\Services\External\ProcessExternalPost;
use App\Utils\Enums\ExternalPostStatus;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Materializes the classified post into a real Lost/Found/Seen post + Pet
 * (flagged as an Instagram import), then triggers photo-based enrichment.
 */
class ProcessExternalPostJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $externalPostId) {}

    public function handle(ProcessExternalPost $processor): void
    {
        $post = ExternalPost::find($this->externalPostId);

        if ($post === null) {
            return;
        }

        $classification = Arr::get($post->raw ?? [], 'classification');

        if (empty($classification)) {
            $post->markStatus(ExternalPostStatus::Failed, 'Sin datos de clasificación');

            return;
        }

        try {
            DB::beginTransaction();

            $model = $processor->execute($post, $classification);

            DB::commit();

            if ($model === null) {
                $post->markStatus(ExternalPostStatus::Skipped, 'Clasificación no apta para crear posteo');

                return;
            }

            $post->markStatus(ExternalPostStatus::Processed);

            EnrichExternalPetHuellarJob::dispatch($post->id);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error("Failed processing ExternalPost #{$post->id}: {$e->getMessage()}");
            $post->markStatus(ExternalPostStatus::Failed, $e->getMessage());
        }
    }
}
