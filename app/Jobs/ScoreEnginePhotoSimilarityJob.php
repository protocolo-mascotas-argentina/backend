<?php

namespace App\Jobs;

use App\Actions\EmbedPetPhotos;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\PetPhotoSimilarityRun;
use App\Models\SeenPet;
use App\Services\Comparison\EnginePhotoCheck;
use App\Services\Comparison\MatchAlerter;
use App\Services\PhotoSimilarity\PhotoSimilarityCandidates;
use App\Utils\Enums\PostStatus;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;

/**
 * Photo similarity the matching engine asks for on its own, for a found or
 * seen post with a plausible pair, so photos can escalate a match sitting just
 * below the threshold. Skips the apoyos gate (spend is capped upstream by
 * {@see EnginePhotoCheck}) and, once scored,
 * re-evaluates the post's pending pairs.
 *
 * Unique only until it starts, so a rescan arriving mid-run can still queue a
 * follow-up.
 */
class ScoreEnginePhotoSimilarityJob extends ScorePostPhotoSimilarityJob implements ShouldBeUniqueUntilProcessing
{
    public function __construct(FoundPet|SeenPet $post)
    {
        parent::__construct($post, source: PetPhotoSimilarityRun::SOURCE_ENGINE);
    }

    public function uniqueId(): string
    {
        return parent::uniqueId().':'.PetPhotoSimilarityRun::SOURCE_ENGINE;
    }

    public function handle(PhotoSimilarityCandidates $candidates, EmbedPetPhotos $embedder): void
    {
        parent::handle($candidates, $embedder);

        $post = $this->post->fresh();

        if ($post instanceof FoundPet || $post instanceof SeenPet) {
            app(MatchAlerter::class)->evaluatePairsOf($post);
        }
    }

    protected function skipsSupportGate(LostPet|FoundPet|SeenPet $post): bool
    {
        return $post->status === PostStatus::ACTIVE->value;
    }
}
