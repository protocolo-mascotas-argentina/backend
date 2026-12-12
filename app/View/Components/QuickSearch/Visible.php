<?php

namespace App\View\Components\QuickSearch;

use App\Services\QuickSearch\QuickSearchAccess;
use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * Renders its slot (a menu link, a teaser) only for whoever the "Buscador"
 * beta is open to.
 */
class Visible extends Component
{
    public function __construct(private readonly QuickSearchAccess $access) {}

    public function shouldRender(): bool
    {
        return $this->access->isVisibleTo(auth()->user());
    }

    public function render(): View
    {
        return view('components.quick-search.visible');
    }
}
