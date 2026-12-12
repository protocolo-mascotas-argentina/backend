<?php

namespace App\Traits;

use App\Enums\MediaCategory;
use App\Models\User;
use App\Services\Media\MediaClassification;
use App\Services\Media\MediaGate;
use Spatie\MediaLibrary\MediaCollections\Models\Collections\MediaCollection;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Audience-aware access to a model's media.
 *
 * Callers are expected to ask for the set they mean — {@see self::publicPhotos()}
 * for anything a stranger or a social preview can reach, {@see self::visiblePhotos()}
 * for a page rendered to a known viewer, {@see self::allPhotos()} only for
 * maintenance tooling. Calling getMedia('photos') directly bypasses the gate and
 * is what MediaVisibilityGuardTest exists to catch.
 */
trait HasClassifiedMedia
{
    /**
     * @return MediaCollection<int, Media>
     */
    public function visibleMedia(string $collection, ?User $viewer = null): MediaCollection
    {
        $gate = app(MediaGate::class);

        return $this->getMedia($collection)
            ->each(fn (Media $media): Media => $media->setRelation('model', $this))
            ->filter(fn (Media $media): bool => $gate->allows($media, $viewer))
            ->values();
    }

    /**
     * @return MediaCollection<int, Media>
     */
    public function visiblePhotos(?User $viewer = null): MediaCollection
    {
        return $this->visibleMedia('photos', $viewer);
    }

    /**
     * Photos safe for anyone: listings, maps, search results, social previews,
     * printed flyers and PDFs.
     *
     * @return MediaCollection<int, Media>
     */
    public function publicPhotos(): MediaCollection
    {
        return $this->visibleMedia('photos', null);
    }

    /**
     * Public shots of the animal itself, for data that leaves the site (public
     * API, MCP, partner documents). Posters and photos with people are left out
     * whatever their visibility: they tend to carry phone numbers.
     *
     * @return MediaCollection<int, Media>
     */
    public function publicPetShots(): MediaCollection
    {
        return $this->publicPhotos()
            ->filter(fn (Media $media): bool => $this->classificationOf($media)->category === MediaCategory::PetPhoto)
            ->values();
    }

    /**
     * The image that represents this pet in public. Restricting the first photo
     * promotes the next public one rather than blanking the post.
     */
    public function primaryPublicPhoto(): ?Media
    {
        return $this->publicPhotos()->first();
    }

    /**
     * Every photo, gate bypassed. For maintenance commands and repair tooling
     * that must operate on files regardless of who may look at them.
     *
     * @return MediaCollection<int, Media>
     */
    public function allPhotos(): MediaCollection
    {
        return $this->getMedia('photos');
    }

    public function classificationOf(Media $media): MediaClassification
    {
        return MediaClassification::for($media);
    }

    public function hasRestrictedPhotos(): bool
    {
        return $this->allPhotos()->count() !== $this->publicPhotos()->count();
    }

    /**
     * Photos nobody has classified yet, so they still sit on the collection
     * default. Feeds the review queue.
     *
     * @return MediaCollection<int, Media>
     */
    public function unreviewedPhotos(): MediaCollection
    {
        return $this->allPhotos()
            ->filter(fn (Media $media): bool => ! MediaClassification::for($media)->isReviewed())
            ->values();
    }
}
