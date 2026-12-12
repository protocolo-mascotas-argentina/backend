<?php

namespace App\View\Components\ReviewLists;

use App\Models\Pet;
use App\Services\ReviewList\ReviewListComposer;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\Component;

/**
 * One-click button that opens a review list around a pet with the default
 * settings, already holding the pairs the community voted up.
 */
class QuickCreate extends Component
{
    public function __construct(public Pet $pet) {}

    public function shouldRender(): bool
    {
        return Auth::user()?->can('manage lists') === true;
    }

    public function render(): View|Closure|string
    {
        return view('components.review-lists.quick-create', [
            'endorsedCount' => app(ReviewListComposer::class)->endorsedPairs($this->pet)->count(),
        ]);
    }
}
