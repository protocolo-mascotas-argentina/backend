<?php

namespace App\Jobs;

use App\Actions\EmbedPetPhotos;
use App\Enums\PhotoSimilarityRunStatus;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\PetPhotoSimilarityRun;
use App\Models\SeenPet;
use App\Services\PhotoSimilarity\FullPhotoSearch;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;
use Throwable;

/**
 * A moderator's "búsqueda completa": embeds the post's own photos (whatever its
 * apoyos or status) and runs {@see FullPhotoSearch} against the whole corpus.
 * The hits are kept on the {@see PetPhotoSimilarityRun} itself, never in
 * `pet_photo_similarities`, so the shadow statistics only ever reflect engine
 * candidates.
 */
class RunFullPhotoSearchJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public int $timeout = 900;

    public function __construct(
        public LostPet|FoundPet|SeenPet $post,
        public int $runId,
    ) {
        $this->onQueue((string) config('biz.photo_similarity.queue', 'photo-similarity'));
    }

    public function handle(EmbedPetPhotos $embedder, FullPhotoSearch $search): void
    {
        $run = PetPhotoSimilarityRun::query()->find($this->runId);
        $post = $this->post->fresh();

        if ($run === null || $post === null) {
            return;
        }

        $run->update(['status' => PhotoSimilarityRunStatus::Running, 'started_at' => now()]);

        try {
            if (! config('biz.photo_similarity.enabled')) {
                $this->finish($run, PhotoSimilarityRunStatus::Disabled, $embedder);

                return;
            }

            $seedEmbeddings = $post->petable === null ? collect() : $embedder->execute($post->petable);

            if ($seedEmbeddings->isEmpty()) {
                $status = $embedder->report()['errors'] === [] ? PhotoSimilarityRunStatus::NoPhotos : PhotoSimilarityRunStatus::Failed;
                $this->finish($run, $status, $embedder);

                return;
            }

            $this->finish($run, PhotoSimilarityRunStatus::Completed, $embedder, $search->search($post, $seedEmbeddings));
        } catch (Throwable $e) {
            $this->finish($run, PhotoSimilarityRunStatus::Failed, $embedder, error: $e->getMessage());

            throw $e;
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $results
     */
    private function finish(PetPhotoSimilarityRun $run, PhotoSimilarityRunStatus $status, EmbedPetPhotos $embedder, array $results = [], ?string $error = null): void
    {
        $report = $embedder->report();
        $error ??= $report['errors'] === [] ? null : implode(' | ', $report['errors']);

        $run->update([
            'status' => $status,
            'pairs_total' => min(count($results), 65535),
            'pairs_scored' => min(count($results), 65535),
            'photos_embedded' => $report['embedded'],
            'results' => $results,
            'error' => $error === null ? null : Str::limit($error, 1000),
            'finished_at' => now(),
        ]);
    }

    public function failed(Throwable $exception): void
    {
        logger()->error("RunFullPhotoSearchJob failed for run {$this->runId}: ".$exception->getMessage());
    }
}
