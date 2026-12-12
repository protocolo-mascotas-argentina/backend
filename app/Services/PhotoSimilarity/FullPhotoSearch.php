<?php

namespace App\Services\PhotoSimilarity;

use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\PetPhotoEmbedding;
use App\Models\SeenPet;
use App\Utils\Enums\PostStatus;
use Illuminate\Support\Collection;

/**
 * Compares one post's embedded photos against every embedded photo in the
 * corpus, with none of the matching engine's filters: species, gender, zone
 * and dates are ignored on purpose, since a wrong value typed by a user is
 * exactly what hides the match. Moderators filter the hits afterwards.
 *
 * Posts whose case is over (reunited, deceased, adopted) and soft-deleted ones
 * are left out. Each pet is scored by its best photo pair.
 */
class FullPhotoSearch
{
    /**
     * @param  Collection<int, PetPhotoEmbedding>  $seedEmbeddings
     * @return array<int, array{kind: string, post_id: int, pet_id: int, score: float, seed_media_id: int, media_id: int}>
     */
    public function search(LostPet|FoundPet|SeenPet $seed, Collection $seedEmbeddings): array
    {
        $minScore = (float) config('biz.photo_similarity.full_search_min_score', 0.60);
        $maxResults = max(1, (int) config('biz.photo_similarity.full_search_max_results', 100));

        $seedVectors = $seedEmbeddings
            ->map(fn (PetPhotoEmbedding $embedding): array => ['media_id' => $embedding->media_id, 'vector' => $embedding->vectorValues()])
            ->all();

        /** @var array<int, array{score: float, seed_media_id: int, media_id: int}> $bestByPet */
        $bestByPet = [];

        PetPhotoEmbedding::query()
            ->where('model', (string) config('biz.photo_similarity.embedding_model'))
            ->where('pet_visible', true)
            ->whereNotNull('vector')
            ->where('pet_id', '!=', $seed->petable_id)
            ->select(['id', 'pet_id', 'media_id', 'vector'])
            ->lazyById(500)
            ->each(function (PetPhotoEmbedding $embedding) use ($seedVectors, &$bestByPet): void {
                $candidate = $embedding->vectorValues();

                foreach ($seedVectors as $seedVector) {
                    $score = VectorCodec::cosine($seedVector['vector'], $candidate);

                    if ($score > ($bestByPet[$embedding->pet_id]['score'] ?? -1.0)) {
                        $bestByPet[$embedding->pet_id] = [
                            'score' => $score,
                            'seed_media_id' => $seedVector['media_id'],
                            'media_id' => $embedding->media_id,
                        ];
                    }
                }
            });

        $bestByPet = array_filter($bestByPet, fn (array $best): bool => $best['score'] >= $minScore);
        uasort($bestByPet, fn (array $a, array $b): int => $b['score'] <=> $a['score']);

        $pets = Pet::query()
            ->whereIn('id', array_keys($bestByPet))
            ->with(['lostPet', 'foundPet', 'seenPet'])
            ->get()
            ->keyBy('id');

        $results = [];

        foreach ($bestByPet as $petId => $best) {
            $post = $pets->get($petId)?->getCasePost();

            if ($post === null || in_array($post->status, self::closedStatuses(), true)) {
                continue;
            }

            $results[] = [
                'kind' => $post->kind()->value,
                'post_id' => $post->getKey(),
                'pet_id' => $petId,
                'score' => round($best['score'], 4),
                'seed_media_id' => $best['seed_media_id'],
                'media_id' => $best['media_id'],
            ];

            if (count($results) >= $maxResults) {
                break;
            }
        }

        return $results;
    }

    /**
     * Active posts whose photos are not in the corpus yet, so the moderator
     * knows how much the search cannot see.
     */
    public function unindexedActivePosts(): int
    {
        $indexedPets = PetPhotoEmbedding::query()
            ->where('model', (string) config('biz.photo_similarity.embedding_model'))
            ->whereNotNull('vector')
            ->select('pet_id');

        return collect([LostPet::class, FoundPet::class, SeenPet::class])
            ->sum(fn (string $model): int => $model::query()
                ->where('status', PostStatus::ACTIVE->value)
                ->whereNotIn('petable_id', $indexedPets)
                ->count());
    }

    /**
     * @return array<int, string>
     */
    public static function closedStatuses(): array
    {
        return [PostStatus::REUNITED->value, PostStatus::DECEASED->value, PostStatus::ADOPTED->value];
    }
}
