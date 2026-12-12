<?php

namespace App\View\Components\ReviewLists;

use App\Models\PetComparison;
use App\Models\PetSightseeing;
use App\Models\ReviewList;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\Component;

/**
 * "Agregar a lista": drops a pair into one of the open review lists, or into
 * a new one, in a single click. Only rendered for the team.
 */
class AddToList extends Component
{
    public function __construct(public PetComparison|PetSightseeing $pair) {}

    public function shouldRender(): bool
    {
        return Auth::user()?->can('manage lists') === true;
    }

    public function render(): View|Closure|string
    {
        return view('components.review-lists.add-to-list', [
            'reviewLists' => $this->openLists(),
        ]);
    }

    /**
     * A page may render the button once per row: the lists are read once.
     *
     * @return Collection<int, ReviewList>
     */
    private function openLists(): Collection
    {
        return once(fn (): Collection => ReviewList::query()->alive()->latest()->limit(20)->get(['id', 'ulid', 'title']));
    }
}
