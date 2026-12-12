<?php

namespace App\Services\PhotoSimilarity;

use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\PetComparison;
use App\Models\PetSightseeing;
use App\Models\SeenPet;
use App\Utils\Enums\PostStatus;
use Illuminate\Support\Collection;

/**
 * Decides which posts are worth paying photo similarity for, and which pairs to
 * score for them.
 *
 * Only active posts with at least `biz.photo_similarity.min_supports` apoyos
 * solidarios qualify: support is the signal that someone is following the case.
 * Pairs are taken read-only from the candidates the matching engine already
 * produced, best engine score first, capped per post.
 */
class PhotoSimilarityCandidates
{
    public function isEligible(LostPet|FoundPet|SeenPet $post): bool
    {
        return config('biz.photo_similarity.enabled')
            && $post->status === PostStatus::ACTIVE->value
            && (int) $post->supports_count >= max(1, (int) config('biz.photo_similarity.min_supports', 1));
    }

    /**
     * @return Collection<int, array{0: LostPet, 1: FoundPet|SeenPet}>
     */
    public function pairsFor(LostPet|FoundPet|SeenPet $post): Collection
    {
        $limit = max(1, (int) config('biz.photo_similarity.max_pairs_per_post', 30));

        $candidates = match (true) {
            $post instanceof LostPet => $this->comparisonsQuery('lost_pet_id', $post, $limit)
                ->concat($this->sightseeingsQuery('lost_pet_id', $post, $limit)),
            $post instanceof FoundPet => $this->comparisonsQuery('found_pet_id', $post, $limit),
            $post instanceof SeenPet => $this->sightseeingsQuery('seen_pet_id', $post, $limit),
        };

        return $candidates
            ->sortByDesc('score')
            ->take($limit)
            ->map(fn (PetComparison|PetSightseeing $candidate): array => [
                $candidate->lostPet,
                $candidate instanceof PetComparison ? $candidate->foundPet : $candidate->seenPet,
            ])
            ->filter(fn (array $pair): bool => $pair[0] !== null && $pair[1] !== null)
            ->values();
    }

    /**
     * @return Collection<int, PetComparison>
     */
    private function comparisonsQuery(string $column, LostPet|FoundPet $post, int $limit): Collection
    {
        return PetComparison::query()
            ->where($column, $post->getKey())
            ->with(['lostPet.petable', 'foundPet.petable'])
            ->orderByDesc('score')
            ->limit($limit)
            ->get();
    }

    /**
     * @return Collection<int, PetSightseeing>
     */
    private function sightseeingsQuery(string $column, LostPet|SeenPet $post, int $limit): Collection
    {
        return PetSightseeing::query()
            ->where($column, $post->getKey())
            ->with(['lostPet.petable', 'seenPet.petable'])
            ->orderByDesc('score')
            ->limit($limit)
            ->get();
    }
}
