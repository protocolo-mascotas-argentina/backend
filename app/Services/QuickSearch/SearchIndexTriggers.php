<?php

namespace App\Services\QuickSearch;

use App\Jobs\IndexPetSearchDocumentJob;
use App\Models\FoundPet;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\SeenPet;
use Illuminate\Database\Eloquent\Model;

/**
 * Re-indexes a pet for "Búsqueda rápida" whenever something its document is
 * written from changes: the pet, its post, or the post's location. Frescura
 * first: a post must be findable minutes after it is published, not the next
 * day. The nightly rebuild catches whatever slips through (tags, for one,
 * change without saving the pet).
 */
class SearchIndexTriggers
{
    private const LOCATION_FIELDS = ['lat', 'lng', 'zone', 'city', 'state'];

    public static function register(): void
    {
        Pet::saved(fn (Pet $pet) => self::reindex($pet->getKey()));
        Pet::deleted(fn (Pet $pet) => self::reindex($pet->getKey()));

        foreach ([LostPet::class, FoundPet::class, SeenPet::class] as $postClass) {
            $postClass::saved(fn (Model $post) => self::dispatchForPost($post));
            $postClass::deleted(fn (Model $post) => self::dispatchForPost($post));
        }

        Location::updated(function (Location $location): void {
            if (! self::enabled() || ! $location->wasChanged(self::LOCATION_FIELDS)) {
                return;
            }

            foreach ([LostPet::class, FoundPet::class, SeenPet::class] as $postClass) {
                $postClass::query()
                    ->where('location_id', $location->getKey())
                    ->where('petable_type', (new Pet)->getMorphClass())
                    ->pluck('petable_id')
                    ->each(fn ($petId) => self::reindex((int) $petId));
            }
        });
    }

    private static function dispatchForPost(Model $post): void
    {
        if ($post->getAttribute('petable_type') !== (new Pet)->getMorphClass() || $post->getAttribute('petable_id') === null) {
            return;
        }

        self::reindex((int) $post->getAttribute('petable_id'));
    }

    /**
     * Queue a pet's reindex from places that change what its document is
     * written from without saving the pet, such as syncing its tags.
     */
    public static function reindex(?int $petId): void
    {
        if ($petId === null || ! self::enabled()) {
            return;
        }

        IndexPetSearchDocumentJob::dispatch($petId)->afterCommit();
    }

    private static function enabled(): bool
    {
        return (bool) config('biz.quick_search.enabled');
    }
}
