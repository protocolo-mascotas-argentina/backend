<?php

namespace App\View\Components\Pet\V2;

use App\Models\Pet;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\View\Component;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Photos extends Component
{
    private const MAX_PHOTOS = 8;

    public bool $canUploadMore;

    public bool $hasPhotos;

    /**
     * @param  Collection<int, Media>  $images
     */
    public function __construct(
        public Pet $pet,
        public Collection $images,
    ) {
        $this->hasPhotos = $this->images->isNotEmpty();
        $this->canUploadMore = $this->images->count() < self::MAX_PHOTOS;
    }

    public function render(): View|Closure|string
    {
        return view('components.pet.v2.photos');
    }
}
