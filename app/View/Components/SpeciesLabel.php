<?php

namespace App\View\Components;

use App\Utils\Enums\Species;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class SpeciesLabel extends Component
{
    /**
     * Create a new component instance.
     */
    public function __construct(protected string $species, protected int $size = 8)
    {
        //
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View|Closure|string
    {
        $label = match ($this->species) {
            Species::DOG->value => 'Canino',
            Species::CAT->value => 'Felino',
            default => null,
        };

        return view('components.species-label', [
            'species' => $this->species,
            'size' => $this->size,
            'label' => $label,
        ]);
    }
}
