<?php

namespace App\Services\QuickSearch;

use App\Enums\PetPostKind;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\PetSearchDocument;
use App\Models\QuickSearch;
use App\Models\SeenPet;
use Illuminate\Support\Collection;

/**
 * What a Buscador result shows, on the results page and in the extension. The
 * pictures are the post's public thumbnail and its larger optimized copy (for
 * the extension's side-by-side view), which cover both Media Library photos
 * and legacy uploads.
 */
class QuickSearchResultCards
{
    public function __construct(private QuickSearchRanker $ranker) {}

    /**
     * @return Collection<int, array{key: string, kind: string, postId: int, kindLabel: string, url: string, thumbnail: ?string, photo: ?string, zone: ?string, reference: string, reasons: array<int, string>, feedback: ?int}>
     */
    public function for(QuickSearch $search, RankOptions $options = new RankOptions): Collection
    {
        return $this->ranker->rank($search, $options)->map(fn (array $result): array => $this->card($result, $search));
    }

    /**
     * @param  array{document: PetSearchDocument, post: LostPet|FoundPet|SeenPet, pet: Pet, score: float, distance_km: ?float, reasons: array<int, string>}  $result
     * @return array{key: string, kind: string, postId: int, kindLabel: string, url: string, thumbnail: ?string, photo: ?string, zone: ?string, reference: string, reasons: array<int, string>, feedback: ?int}
     */
    public function card(array $result, QuickSearch $search): array
    {
        $post = $result['post'];
        $pet = $post->petable instanceof Pet ? $post->petable : $result['pet'];
        $kind = $post->kind();
        $key = $kind->value.':'.$post->getKey();

        return [
            'key' => $key,
            'kind' => $kind->value,
            'postId' => $post->getKey(),
            'kindLabel' => match ($kind) {
                PetPostKind::Lost => 'Perdida',
                PetPostKind::Found => 'Encontrada',
                PetPostKind::Seen => 'Avistada',
            },
            'url' => route('pet.profile', $pet),
            'thumbnail' => $post->getThumbnailURL(),
            'photo' => $post->getPictureURL(),
            'zone' => $post->location->zone ?: $post->location->city,
            'reference' => $pet->reference(),
            'reasons' => array_slice($result['reasons'], 0, 6),
            'feedback' => $search->feedbackFor($key),
        ];
    }
}
