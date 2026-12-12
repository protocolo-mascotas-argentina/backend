<?php

namespace App\Jobs;

use App\Actions\EmbedPetPhotos;
use App\Actions\ScorePhotoSimilarity;
use App\Enums\PhotoSimilarityRunStatus;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\PetPhotoSimilarityRun;
use App\Models\SeenPet;
use App\Services\PhotoSimilarity\PhotoSimilarityCandidates;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;
use Throwable;

/**
 * Scores photo similarity for every candidate pair of one supported post. Runs
 * on its own queue so it never competes with form processing, and is unique per
 * post so a burst of apoyos collapses into a single run.
 *
 * `force` is for a moderator asking explicitly: it skips the support and
 * status requirements, but never the feature switch, and embeds the post's own
 * photos even when it has no pairs yet.
 *
 * Every run leaves a {@see PetPhotoSimilarityRun} with its outcome. A manual
 * run creates that record when it is queued, so a run nobody picks up stays
 * visibly "en cola".
 */
class ScorePostPhotoSimilarityJob implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public int $timeout = 900;

    public int $uniqueFor = 3600;

    public function __construct(
        public LostPet|FoundPet|SeenPet $post,
        public bool $force = false,
        public string $source = PetPhotoSimilarityRun::SOURCE_SUPPORT,
        public ?int $runId = null,
    ) {
        $this->onQueue((string) config('biz.photo_similarity.queue', 'photo-similarity'));
    }

    /**
     * Automatic runs collapse per post; a manual run is its own request and is
     * never swallowed by one already queued.
     */
    public function uniqueId(): string
    {
        return $this->post->getMorphClass().':'.$this->post->getKey().':'.($this->runId ?? 'auto');
    }

    public function handle(PhotoSimilarityCandidates $candidates, EmbedPetPhotos $embedder): void
    {
        $post = $this->post->fresh();

        if ($post === null) {
            return;
        }

        $run = $this->startRun($post);

        try {
            $this->score($post, $run, $candidates, $embedder);
        } catch (Throwable $e) {
            $this->finish($run, PhotoSimilarityRunStatus::Failed, $embedder, error: $e->getMessage());

            throw $e;
        }
    }

    private function score(LostPet|FoundPet|SeenPet $post, PetPhotoSimilarityRun $run, PhotoSimilarityCandidates $candidates, EmbedPetPhotos $embedder): void
    {
        if (! config('biz.photo_similarity.enabled')) {
            $this->finish($run, PhotoSimilarityRunStatus::Disabled, $embedder);

            return;
        }

        if (! $this->skipsSupportGate($post) && ! $candidates->isEligible($post)) {
            $this->finish($run, PhotoSimilarityRunStatus::Ineligible, $embedder);

            return;
        }

        $ownPhotos = $this->force && $post->petable !== null
            ? $embedder->execute($post->petable)->count()
            : null;

        $pairs = $candidates->pairsFor($post);
        $run->update(['pairs_total' => $pairs->count()]);

        $scorer = app(ScorePhotoSimilarity::class, ['embedder' => $embedder]);
        $scored = 0;

        foreach ($pairs as [$lostPet, $counterpart]) {
            if ($scorer->execute($lostPet, $counterpart) !== null) {
                $scored++;
            }
        }

        $errors = $embedder->report()['errors'];

        $status = match (true) {
            $scored > 0 => PhotoSimilarityRunStatus::Completed,
            $errors !== [] => PhotoSimilarityRunStatus::Failed,
            $ownPhotos === 0 => PhotoSimilarityRunStatus::NoPhotos,
            $pairs->isEmpty() => PhotoSimilarityRunStatus::NoPairs,
            default => PhotoSimilarityRunStatus::NoPhotos,
        };

        $this->finish($run, $status, $embedder, $scored);
    }

    /**
     * A moderator's forced run goes ahead regardless of apoyos or status.
     */
    protected function skipsSupportGate(LostPet|FoundPet|SeenPet $post): bool
    {
        return $this->force;
    }

    private function startRun(LostPet|FoundPet|SeenPet $post): PetPhotoSimilarityRun
    {
        $run = $this->runId !== null ? PetPhotoSimilarityRun::query()->find($this->runId) : null;
        $run ??= PetPhotoSimilarityRun::queueFor($post, $this->source);

        $run->update(['status' => PhotoSimilarityRunStatus::Running, 'started_at' => now()]);

        return $run;
    }

    private function finish(PetPhotoSimilarityRun $run, PhotoSimilarityRunStatus $status, EmbedPetPhotos $embedder, int $scored = 0, ?string $error = null): void
    {
        $report = $embedder->report();
        $error ??= $report['errors'] === [] ? null : implode(' | ', $report['errors']);

        $run->update([
            'status' => $status,
            'pairs_scored' => $scored,
            'photos_embedded' => $report['embedded'],
            'error' => $error === null ? null : Str::limit($error, 1000),
            'finished_at' => now(),
        ]);
    }

    public function failed(Throwable $exception): void
    {
        logger()->error(
            "ScorePostPhotoSimilarityJob failed for {$this->uniqueId()}: ".$exception->getMessage()
        );
    }
}
