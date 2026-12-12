<?php

namespace App\Services\PhotoLookup;

use App\Enums\PetPostKind;
use App\Enums\PhotoLookupStatus;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\PhotoLookup;
use App\Models\SeenPet;
use App\Services\Media\MediaGate;
use Illuminate\Support\Collection;

/**
 * What a result shows, on the results page and in the extension. The picture
 * is always the post's public one, never the photo that matched, which may be
 * restricted. `photo` is the larger copy for side-by-side comparison; it is
 * null until that copy exists, never the original upload.
 */
class PhotoLookupResultCards
{
    public function __construct(private MediaGate $gate) {}

    /**
     * @return Collection<int, array{url: string, thumbnail: ?string, photo: ?string, kind: string, kindLabel: string, zone: ?string, reference: string}>
     */
    public function for(PhotoLookup $lookup): Collection
    {
        return $lookup->resolvedResults()->map(fn (array $result): array => $this->card($result));
    }

    /**
     * A search as the browser extension reads it: where it stands, its
     * results once completed, and where to see it or report the case.
     *
     * @return array{id: int, status: string, finished: bool, page_url: string, few_results: bool, results: array<int, array<string, mixed>>, report_urls: ?array{lost: string, found: string}}
     */
    public function present(PhotoLookup $lookup): array
    {
        $completed = $lookup->status === PhotoLookupStatus::Completed;

        return [
            'id' => $lookup->getKey(),
            'status' => $lookup->status->value,
            'finished' => $lookup->status->isFinished(),
            'page_url' => route('photo-lookup.show', $lookup),
            'few_results' => $lookup->hasFewResults(),
            'results' => $completed
                ? $this->for($lookup)->map(fn (array $card): array => [
                    'url' => $card['url'],
                    'thumbnail' => $card['thumbnail'],
                    'photo' => $card['photo'],
                    'kind' => $card['kind'],
                    'kind_label' => $card['kindLabel'],
                    'zone' => $card['zone'],
                    'reference' => $card['reference'],
                ])->all()
                : [],
            'report_urls' => $completed ? [
                'lost' => route('photo-lookup.handoff', [$lookup, 'perdido']),
                'found' => route('photo-lookup.handoff', [$lookup, 'encontrado']),
            ] : null,
        ];
    }

    /**
     * @param  array{post: LostPet|FoundPet|SeenPet, kind: PetPostKind, score: float}  $result
     * @return array{url: string, thumbnail: ?string, photo: ?string, kind: string, kindLabel: string, zone: ?string, reference: string}
     */
    private function card(array $result): array
    {
        $pet = $result['post']->petable;
        $photo = $pet?->primaryPublicPhoto();

        return [
            'url' => $pet !== null ? route('pet.profile', $pet) : '#',
            'thumbnail' => $photo !== null ? $this->gate->url($photo, 'thumb') : null,
            'photo' => $photo !== null && $photo->hasGeneratedConversion('optimized') ? $this->gate->url($photo, 'optimized') : null,
            'kind' => $result['kind']->value,
            'kindLabel' => match ($result['kind']) {
                PetPostKind::Lost => 'Perdida',
                PetPostKind::Found => 'Encontrada',
                PetPostKind::Seen => 'Avistada',
            },
            'zone' => $result['post']->location->zone ?: $result['post']->location->city,
            'reference' => $pet?->reference() ?? '',
        ];
    }
}
