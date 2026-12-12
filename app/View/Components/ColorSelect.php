<?php

namespace App\View\Components;

use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class ColorSelect extends Component
{
    public array $colors;

    public array $colorLabels;

    public ?string $default;

    public bool $nullable;

    /**
     * Create a new component instance.
     */
    public function __construct(?array $colors = [], ?array $colorLabels = [], ?string $default = null, bool $nullable = false)
    {
        $this->colors = $colors;
        $this->colorLabels = config('biz.color_labels');
        $this->default = $default;
        $this->nullable = $nullable;
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View|Closure|string
    {
        return view('components.color-select');
    }
}
