<?php

namespace App\View\Components;

use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class CoatColorsLabel extends Component
{
    /**
     * Create a new component instance.
     */
    public function __construct(
        protected ?string $coatColor1,
        protected ?string $coatColor2,
        protected ?string $coatColor3
    ) {
        //
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View|Closure|string
    {
        return view('components.coat-colors-label', [
            'coatColor1' => $this->coatColor1,
            'coatColor2' => $this->coatColor2,
            'coatColor3' => $this->coatColor3,
        ]);
    }
}
