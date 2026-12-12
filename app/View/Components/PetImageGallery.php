<?php

namespace App\View\Components;

use App\Enums\MediaCategory;
use App\Enums\MediaVisibility;
use App\Models\Pet;
use App\Services\Media\MediaClassification;
use App\Services\Media\MediaGate;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\View\Component;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * The photo carousel, plus the moderation controls an operator needs while
 * looking at the case.
 *
 * Every URL here comes from {@see MediaGate}, so a restricted image renders
 * through the gated route and a stranger who saves the page markup gets nothing
 * usable.
 */
class PetImageGallery extends Component
{
    /** Stands in for the media id in the classify endpoint, swapped client-side. */
    private const MEDIA_ID_PLACEHOLDER = 'MEDIA_ID';

    public bool $canSetPrimary;

    public bool $canClassify;

    /** @var array<int, array<string, mixed>> */
    public array $payload;

    /** @var array<int, array<string, string|int>> */
    public array $categoryOptions;

    /** @var array<int, array<string, string|int>> */
    public array $visibilityOptions;

    public string $classifyUrlTemplate;

    /**
     * @param  Collection<int, Media>  $images
     */
    public function __construct(
        public Pet $pet,
        public Collection $images,
    ) {
        $gate = app(MediaGate::class);
        $viewer = auth()->user();

        $this->canSetPrimary = $pet->canSetPrimaryPhotoBy($viewer);
        $this->canClassify = $viewer?->can(MediaGate::PERMISSION) === true;

        $this->payload = $images
            ->map(fn (Media $media): array => $this->describe($media, $gate))
            ->values()
            ->all();

        $this->categoryOptions = $this->canClassify
            ? array_map(fn (MediaCategory $category): array => [
                'value' => $category->value,
                'label' => $category->label(),
                'hint' => $category->hint(),
                'defaultVisibility' => $category->defaultVisibility()->value,
            ], MediaCategory::ordered())
            : [];

        $this->visibilityOptions = $this->canClassify
            ? array_map(fn (MediaVisibility $visibility): array => [
                'value' => $visibility->value,
                'label' => $visibility->label(),
                'hint' => $visibility->description(),
            ], MediaVisibility::ordered())
            : [];

        $this->classifyUrlTemplate = $this->canClassify
            ? route('admin.pets.media.classify', ['pet' => $pet, 'media' => self::MEDIA_ID_PLACEHOLDER])
            : '';
    }

    /**
     * @return array<string, mixed>
     */
    private function describe(Media $media, MediaGate $gate): array
    {
        $classification = MediaClassification::for($media);

        return [
            'id' => $media->id,
            'name' => $media->name,
            'url' => $gate->url($media),
            'thumb' => $gate->url($media, 'thumb'),
            'category' => $classification->category->value,
            'categoryLabel' => $classification->category->shortLabel(),
            'visibility' => $classification->visibility->value,
            'visibilityLabel' => $classification->visibility->label(),
            'visibilityBadge' => $classification->visibility->badgeClass(),
            'isPublic' => $classification->visibility->isPublic(),
            'reviewed' => $classification->isReviewed(),
        ];
    }

    public function render(): View|Closure|string
    {
        return view('components.pet-image-gallery');
    }
}
