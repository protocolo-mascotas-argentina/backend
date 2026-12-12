<?php

namespace App\View\Components\Pet\V2;

use App\Models\FoundPet;
use App\Models\Pet;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class GatheringSelector extends Component
{
    public bool $show;

    public bool $isFoundCase;

    /**
     * Attach URL with a __SLUG__ placeholder for the chosen gathering.
     */
    public ?string $attachTemplate = null;

    /**
     * @var list<int>
     */
    public array $assignedIds;

    public function __construct(
        public Pet $pet,
        public bool $isOwner = false,
    ) {
        $post = $pet->lostPet ?? $pet->foundPet;

        $this->show = $isOwner && ! is_null($post);
        $this->isFoundCase = $post instanceof FoundPet;
        $this->assignedIds = $this->show
            ? $post->gatherings->pluck('id')->all()
            : [];

        if ($this->show) {
            $this->attachTemplate = $post->gatheringRoute('attach', '__SLUG__');
        }
    }

    public function render(): View|Closure|string
    {
        return view('components.pet.v2.gathering-selector');
    }
}
