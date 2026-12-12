<?php

namespace App\Services\Posts;

use App\Contracts\PetPost;
use App\Models\Pet;
use App\Services\Process\Geo\DistanceCalc;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * One case as the browser gets it: the shape every map pin, search result and
 * marquee tile is drawn from.
 *
 * The maps, the search results and the moderator's finder each built this array
 * by hand, and they had drifted — one page called a sighted pet "encontrado",
 * another shipped no species so every pin drew the same icon, a third left out
 * the story the info window renders. The keys are a public contract with the
 * Alpine and Google Maps code, so they live in one file.
 */
class PetPostCard
{
    public function __construct(private readonly DistanceCalc $distanceCalc) {}

    /**
     * @param  iterable<int, PetPost&Model>  $posts
     * @param  float|null  $fromLatitude  Centre of the search, to measure from.
     * @return array<int, array<string, mixed>>
     */
    public function forAll(iterable $posts, ?float $fromLatitude = null, ?float $fromLongitude = null): array
    {
        return Collection::make($posts)
            ->map(fn (PetPost&Model $post): array => $this->for($post, $fromLatitude, $fromLongitude))
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    public function for(PetPost&Model $post, ?float $fromLatitude = null, ?float $fromLongitude = null): array
    {
        $pet = $post->getRelationValue('petable');
        $pet = $pet instanceof Pet ? $pet : null;
        $location = $post->getRelationValue('location');

        $latitude = (float) ($location->lat ?? 0);
        $longitude = (float) ($location->lng ?? 0);
        $occurredAt = $post->occurredAt();

        $pet?->viewedThrough($post);
        $collar = $pet?->collar;

        return [
            'id' => $post->getKey(),
            'petId' => $post->getAttribute('petable_id'),
            'name' => $post->getAttribute('pet_name'),
            'status' => $post->kind()->value,
            'species' => $this->species($post),
            'details' => $pet === null ? '' : trim($pet->getGenderEmoji().' '.$pet->getGenderText()),
            'story' => $location === null ? '' : $post->getStory(),
            'latitude' => $latitude,
            'longitude' => $longitude,
            'area' => $location->friendly_area ?? null,
            'picture' => $post->getPictureURL(),
            'thumbnail' => $post->getThumbnailURL(),
            'collar' => $collar ?? 'N',
            'collarColor' => $collar === 'Y' ? $pet->publicCollarColor() : null,
            'collarDescription' => $collar === 'Y' ? ($pet->publicCollarDescription() ?? '') : '',
            'link' => $post->getAttribute('petable_id')
                ? route('pet.profile', $post->getAttribute('petable_id'))
                : '#',
            'daysAgo' => $occurredAt === null ? null : (int) $occurredAt->diffInDays(now()),
            'eventDate' => $occurredAt?->format('Y-m-d'),
            'distance' => $fromLatitude === null || $fromLongitude === null
                ? null
                : round($this->distanceCalc->calculate($fromLatitude, $fromLongitude, $latitude, $longitude), 2),
        ];
    }

    /**
     * Posts store species both as the enum letter and, for imported cases, as
     * the written word. The pin icons only know two animals.
     */
    private function species(PetPost&Model $post): string
    {
        return match (strtolower(substr((string) $post->getAttribute('species'), 0, 1))) {
            'd' => 'dog',
            'c' => 'cat',
            default => 'unknown',
        };
    }
}
