<?php

namespace App\Actions;

use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\PetPhotoEmbedding;
use App\Models\PetPhotoSimilarity;
use App\Models\SeenPet;
use App\Services\PhotoSimilarity\VectorCodec;
use Illuminate\Support\Collection;

/**
 * Compares the photos of a lost post against those of a found or seen post by
 * embedding cosine similarity, every photo against every photo, and records the
 * best pair. Angle labels are recorded alongside but do not gate the result.
 *
 * Writes only to `pet_photo_similarities`; the matching engine's comparisons
 * are never read for scoring nor modified.
 */
class ScorePhotoSimilarity
{
    public function __construct(private EmbedPetPhotos $embedder) {}

    /**
     * @return PetPhotoSimilarity|null null when either side has no comparable photo
     */
    public function execute(LostPet $lostPet, FoundPet|SeenPet $counterpart): ?PetPhotoSimilarity
    {
        if ($lostPet->petable === null || $counterpart->petable === null) {
            return null;
        }

        $lostEmbeddings = $this->embedder->execute($lostPet->petable);

        if ($lostEmbeddings->isEmpty()) {
            return null;
        }

        $counterpartEmbeddings = $this->embedder->execute($counterpart->petable);

        if ($counterpartEmbeddings->isEmpty()) {
            return null;
        }

        $result = $this->bestPair($lostEmbeddings, $counterpartEmbeddings);

        return PetPhotoSimilarity::updateOrCreate(
            [
                'lost_pet_id' => $lostPet->getKey(),
                'counterpart_type' => $counterpart->getMorphClass(),
                'counterpart_id' => $counterpart->getKey(),
                'model' => (string) config('biz.photo_similarity.embedding_model'),
            ],
            $result,
        );
    }

    /**
     * @param  Collection<int, PetPhotoEmbedding>  $left
     * @param  Collection<int, PetPhotoEmbedding>  $right
     * @return array{score: float, same_view_score: ?float, best_lost_media_id: int, best_counterpart_media_id: int, best_views: string, compared_pairs: int, same_view_pairs: int}
     */
    private function bestPair(Collection $left, Collection $right): array
    {
        $best = null;
        $bestSameView = null;
        $pairs = 0;
        $sameViewPairs = 0;

        $rightVectors = $right->map(fn (PetPhotoEmbedding $embedding): array => $embedding->vectorValues());

        foreach ($left as $lostEmbedding) {
            $lostVector = $lostEmbedding->vectorValues();

            foreach ($right as $index => $counterpartEmbedding) {
                $score = VectorCodec::cosine($lostVector, $rightVectors[$index]);
                $pairs++;

                $sameView = $lostEmbedding->view !== null && $lostEmbedding->view === $counterpartEmbedding->view;

                if ($sameView) {
                    $sameViewPairs++;
                    $bestSameView = max($bestSameView ?? -1.0, $score);
                }

                if ($best === null || $score > $best['score']) {
                    $best = ['score' => $score, 'lost' => $lostEmbedding, 'counterpart' => $counterpartEmbedding];
                }
            }
        }

        return [
            'score' => round($best['score'], 4),
            'same_view_score' => $bestSameView === null ? null : round($bestSameView, 4),
            'best_lost_media_id' => $best['lost']->media_id,
            'best_counterpart_media_id' => $best['counterpart']->media_id,
            'best_views' => ($best['lost']->view->value ?? '?').'/'.($best['counterpart']->view->value ?? '?'),
            'compared_pairs' => $pairs,
            'same_view_pairs' => $sameViewPairs,
        ];
    }
}
