<?php

namespace App\View\Components;

use Illuminate\View\Component;

class SelectPetGender extends Component
{
    public bool $includeUnknown;

    /**
     * Create a new component instance.
     */
    public function __construct(bool $includeUnknown = true)
    {
        $this->includeUnknown = $includeUnknown;
    }

    /**
     * Get the view / contents that represent the component.
     *
     * @return \Illuminate\View\View|string
     */
    public function render()
    {
        return view('components.select-pet-gender');
    }
}
