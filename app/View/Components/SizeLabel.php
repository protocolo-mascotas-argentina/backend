<?php

namespace App\View\Components;

use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class SizeLabel extends Component
{
    /**
     * Create a new component instance.
     */
    public function __construct(protected ?int $size)
    {
        //
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View|Closure|string
    {
        return view('components.size-label', ['size' => $this->size]);
    }
}
