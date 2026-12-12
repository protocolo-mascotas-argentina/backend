<?php

namespace App\Console\Commands;

use App\Jobs\ScorePostPhotoSimilarityJob;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\PetPhotoSimilarityRun;
use App\Models\SeenPet;
use App\Services\PhotoSimilarity\PhotoSimilarityCandidates;
use App\Utils\Enums\PostStatus;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;

/**
 * Sweeps active supported posts and queues photo similarity for them, so pairs
 * the matching engine found after the apoyo was given also get scored. Photos
 * already embedded are not paid for again.
 */
class ScorePhotoSimilarityCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'app:score-photo-similarity
        {--post= : A single post, as lost:ID, found:ID or seen:ID}
        {--limit=0 : Maximum posts to process (0 = no limit)}
        {--sync : Run inline instead of queueing}
        {--dry-run : List the posts that would be processed and exit}';

    /**
     * @var string
     */
    protected $description = 'Score photo-to-photo similarity (image embeddings) for supported posts, in shadow of the matching engine';

    public function handle(PhotoSimilarityCandidates $candidates): int
    {
        if (! config('biz.photo_similarity.enabled')) {
            $this->error('Photo similarity is disabled (biz.photo_similarity.enabled).');

            return self::FAILURE;
        }

        $posts = $this->option('post')
            ? $this->singlePost((string) $this->option('post'))
            : $this->supportedPosts();

        if ($posts === null) {
            $this->error('Use --post=lost:ID, found:ID or seen:ID.');

            return self::FAILURE;
        }

        $posts = $posts->filter(fn (LostPet|FoundPet|SeenPet $post): bool => $candidates->isEligible($post))->values();

        if ((int) $this->option('limit') > 0) {
            $posts = $posts->take((int) $this->option('limit'));
        }

        if ($posts->isEmpty()) {
            $this->info('No supported posts to score.');

            return self::SUCCESS;
        }

        foreach ($posts as $post) {
            $label = class_basename($post).' #'.$post->getKey().' ('.$post->supports_count.' apoyos)';

            if ($this->option('dry-run')) {
                $this->line($label);

                continue;
            }

            if ($this->option('sync')) {
                ScorePostPhotoSimilarityJob::dispatchSync($post, false, PetPhotoSimilarityRun::SOURCE_SWEEP);
                $this->line("Scored {$label}");

                continue;
            }

            ScorePostPhotoSimilarityJob::dispatch($post, false, PetPhotoSimilarityRun::SOURCE_SWEEP);
            $this->line("Queued {$label}");
        }

        return self::SUCCESS;
    }

    /**
     * @return Collection<int, LostPet|FoundPet|SeenPet>
     */
    private function supportedPosts(): Collection
    {
        $minSupports = max(1, (int) config('biz.photo_similarity.min_supports', 1));

        return collect([LostPet::class, FoundPet::class, SeenPet::class])
            ->flatMap(fn (string $model): Collection => $model::query()
                ->where('status', PostStatus::ACTIVE->value)
                ->where('supports_count', '>=', $minSupports)
                ->orderByDesc('supports_count')
                ->get());
    }

    /**
     * @return Collection<int, LostPet|FoundPet|SeenPet>|null
     */
    private function singlePost(string $reference): ?Collection
    {
        [$type, $id] = array_pad(explode(':', $reference, 2), 2, null);

        $model = match ($type) {
            'lost' => LostPet::class,
            'found' => FoundPet::class,
            'seen' => SeenPet::class,
            default => null,
        };

        if ($model === null || ! is_numeric($id)) {
            return null;
        }

        return collect([$model::query()->find((int) $id)])->filter();
    }
}
