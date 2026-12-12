<?php

namespace App\Services\PetFeatures;

use App\Enums\MediaCategory;
use App\Models\Pet;
use App\Models\PetFeature;
use App\Services\Media\MediaClassification;
use App\Settings\PetFeatureSettings;
use Illuminate\Support\Collection;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * What an extraction reads from a pet: its public shots of the animal and
 * the written description. The fingerprint of those inputs is what makes
 * extraction idempotent, and comparing it with the stored one is how a pet
 * goes stale when photos or text change.
 */
class PetFeatureInputs
{
    public function __construct(private PetFeatureSettings $settings) {}

    /**
     * Public photos of the animal itself, in gallery order, capped.
     *
     * @return Collection<int, Media>
     */
    public function photos(Pet $pet): Collection
    {
        if ($pet->hasInvalidPhoto()) {
            return collect();
        }

        return $pet->publicPetShots()->take(max(1, $this->settings->maxPhotos))->values();
    }

    public function description(Pet $pet): string
    {
        $post = $pet->getCasePost();

        return trim(implode("\n", array_unique(array_filter([
            trim((string) $pet->description),
            trim((string) $post?->additional_notes),
        ]))));
    }

    public function fingerprint(Pet $pet): string
    {
        $mediaIds = $this->photos($pet)->pluck('id')->map(fn ($id): int => (int) $id)->sort()->values()->all();

        return hash('sha256', implode(',', $mediaIds).'|'.$this->description($pet));
    }

    public function isStale(Pet $pet): bool
    {
        return $pet->features_extracted_at !== null && $pet->features_fingerprint !== $this->fingerprint($pet);
    }

    /**
     * Which features still point at a photo that is no longer a public shot
     * of their pet (deleted, restricted, reclassified). Those stay stored but
     * hidden from search until someone re-runs or reviews them.
     *
     * @param  Collection<int, PetFeature>  $features
     * @return array<int, true> feature ids keyed for lookup
     */
    public function orphaned(Collection $features): array
    {
        $mediaIds = $features->pluck('media_id')->filter()->unique()->values()->all();

        if ($mediaIds === []) {
            return [];
        }

        $live = Media::query()
            ->whereIn('id', $mediaIds)
            ->where('model_type', (new Pet)->getMorphClass())
            ->get()
            ->filter(fn (Media $media): bool => $media->collection_name === 'photos'
                && MediaClassification::for($media)->visibility->isPublic()
                && MediaClassification::for($media)->category === MediaCategory::PetPhoto)
            ->mapWithKeys(fn (Media $media): array => [$media->id => (int) $media->model_id]);

        return $features
            ->filter(fn (PetFeature $feature): bool => $feature->media_id !== null && ($live[$feature->media_id] ?? null) !== $feature->pet_id)
            ->mapWithKeys(fn (PetFeature $feature): array => [$feature->id => true])
            ->all();
    }
}
