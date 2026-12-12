<?php

namespace App\View\Components;

use Illuminate\View\Component;

class ToggleSection extends Component
{
    public string $title;

    public string $uniqueId;

    /**
     * Create a new component instance.
     *
     * @return void
     */
    public function __construct(string $title)
    {
        $this->title = $title;
        $this->uniqueId = (string) crc32($title);
    }

    /**
     * Get the view / contents that represent the component.
     *
     * @return \Illuminate\View\View|string
     */
    public function render()
    {
        return view('components.toggle-section');
    }
}
