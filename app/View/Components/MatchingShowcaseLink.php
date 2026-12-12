<?php

namespace App\View\Components;

use App\Services\MatchingShowcase\ShowcasePresenter;
use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * A link to the "así buscamos" replay on /como-funciona, rendered only while
 * a showcase is published so it never promises a real case that isn't there.
 */
class MatchingShowcaseLink extends Component
{
    public function __construct(private readonly ShowcasePresenter $showcases) {}

    public function shouldRender(): bool
    {
        return $this->showcases->published() !== [];
    }

    public function render(): View
    {
        return view('components.matching-showcase-link');
    }
}
