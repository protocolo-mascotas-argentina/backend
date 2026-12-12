<?php

namespace App\Services\Media;

use App\Enums\MediaCategory;
use App\Enums\MediaVisibility;
use Carbon\CarbonImmutable;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * The classification carried by a single media item: what it depicts and who may
 * see it.
 *
 * The values live in the media library's own `custom_properties` JSON rather than
 * in dedicated columns, so the package's table stays untouched across upgrades.
 * Reads always succeed: media that was never classified falls back to the default
 * for its collection, which is what every image predating this feature relies on.
 */
final class MediaClassification
{
    public const KEY_VISIBILITY = 'visibility_level';

    public const KEY_CATEGORY = 'category';

    public const KEY_CLASSIFIED_AT = 'classified_at';

    public const KEY_CLASSIFIED_BY = 'classified_by';

    /**
     * Collections whose contents are generated rather than uploaded. AI posters
     * carry the family's phone number and have always been owner-and-staff only,
     * so they default to the closed level to preserve that exact audience.
     */
    private const GENERATED_POSTER_COLLECTIONS = ['posters', 'poster_stories'];

    public function __construct(
        public readonly MediaCategory $category,
        public readonly MediaVisibility $visibility,
        public readonly ?CarbonImmutable $classifiedAt = null,
        public readonly ?int $classifiedBy = null,
    ) {}

    public static function for(Media $media): self
    {
        $category = MediaCategory::tryFrom((string) $media->getCustomProperty(self::KEY_CATEGORY));
        $visibility = MediaVisibility::tryFrom((int) $media->getCustomProperty(self::KEY_VISIBILITY));
        $classifiedAt = $media->getCustomProperty(self::KEY_CLASSIFIED_AT);

        $defaults = self::defaultsForCollection((string) $media->collection_name);

        return new self(
            $category ?? $defaults->category,
            $visibility ?? $defaults->visibility,
            $classifiedAt ? CarbonImmutable::parse((string) $classifiedAt) : null,
            $media->getCustomProperty(self::KEY_CLASSIFIED_BY) !== null
                ? (int) $media->getCustomProperty(self::KEY_CLASSIFIED_BY)
                : null,
        );
    }

    public static function defaultsForCollection(string $collection): self
    {
        if (in_array($collection, self::GENERATED_POSTER_COLLECTIONS, true)) {
            return new self(MediaCategory::Poster, MediaVisibility::Staff);
        }

        return new self(MediaCategory::default(), MediaCategory::default()->defaultVisibility());
    }

    /**
     * Whether a person has actually looked at this image and decided, as opposed
     * to it merely sitting on the collection default. Drives the review queue.
     */
    public function isReviewed(): bool
    {
        return $this->classifiedAt !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function toCustomProperties(): array
    {
        return [
            self::KEY_CATEGORY => $this->category->value,
            self::KEY_VISIBILITY => $this->visibility->value,
            self::KEY_CLASSIFIED_AT => $this->classifiedAt?->toIso8601String(),
            self::KEY_CLASSIFIED_BY => $this->classifiedBy,
        ];
    }
}
