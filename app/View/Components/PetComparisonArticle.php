<?php

namespace App\View\Components;

use App\Models\PetComparison;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class PetComparisonArticle extends Component
{
    /**
     * Create a new component instance.
     */
    public function __construct(public PetComparison $petComparison)
    {
        //
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View|Closure|string
    {
        return view('components.pet-comparison-article', ['petComparison' => $this->petComparison]);
    }
}
