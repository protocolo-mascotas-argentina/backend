<?php

namespace App\View\Components;

use Illuminate\View\Component;

class TagList extends Component
{
    public array $tags;

    /**
     * Create a new component instance.
     */
    public function __construct(array $tags)
    {
        $this->tags = $tags;
    }

    /**
     * Get the view / contents that represent the component.
     *
     * @return \Illuminate\Contracts\View\View|\Closure|string
     */
    public function render()
    {
        return view('components.tag-list');
    }
}
