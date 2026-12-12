<?php

namespace App\Http\Resources;

use App\Services\PublicApi\PublicPetQueryService;
use App\Utils\Enums\Species;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Public, AI-facing representation of a lost/found/seen pet post.
 *
 * Wraps a LostPet/FoundPet/SeenPet post model. Contact info is never exposed
 * and coordinates are fuzzed via {@see PublicPetQueryService}.
 *
 * @property-read Model $resource
 */
class PublicPetResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $service = app(PublicPetQueryService::class);
        $post = $this->resource;
        $pet = $post->petable;
        $location = $post->location;
        $photo = $service->photoOf($post);

        return [
            'id' => $post->petable_id,
            'type' => $service->typeOf($post),
            'status' => $this->statusLabel($post->status),
            'species' => $this->speciesLabel($pet?->species),
            'pet_name' => $post->pet_name,
            'characteristics' => [
                'breed' => $pet?->breed,
                'size' => $pet?->size,
                'gender' => $pet?->getGenderText(),
                'colors' => $pet?->formatted_coat_colors,
                'coat_length' => $pet?->coat_length,
                'description' => $service->publicText($pet?->description),
            ],
            'tags' => $pet?->viewedThrough($post)->publicTagNames() ?? [],
            'location' => [
                'city' => $location?->city,
                'province' => $location?->state,
                'lat' => PublicPetQueryService::fuzzCoordinate($location?->lat !== null ? (float) $location->lat : null),
                'lng' => PublicPetQueryService::fuzzCoordinate($location?->lng !== null ? (float) $location->lng : null),
            ],
            'dates' => [
                'event_at' => $service->eventDateOf($post)?->format('Y-m-d'),
                'posted_at' => $post->created_at?->format('Y-m-d'),
            ],
            'story' => $service->publicText($post->getStory()),
            'photo' => [
                ...$photo,
                'usage' => $photo['thumbnail'] === null && $photo['full'] === null ? PublicPetQueryService::NO_PHOTO_USAGE : PublicPetQueryService::PHOTO_USAGE,
            ],
            'url' => $post->petable_id ? route('pet.profile', $post->petable_id) : null,
            'contact' => null,
        ];
    }

    private function statusLabel(?string $status): string
    {
        return match ($status) {
            'A' => 'active',
            'R' => 'reunited',
            default => 'unknown',
        };
    }

    private function speciesLabel(?string $species): ?string
    {
        return match ($species) {
            Species::DOG->value => 'dog',
            Species::CAT->value => 'cat',
            default => null,
        };
    }
}
