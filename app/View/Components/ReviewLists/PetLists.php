<?php

namespace App\View\Components\ReviewLists;

use App\Models\Pet;
use App\Models\ReviewList;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\Component;

/**
 * The review lists a pet is part of, on its admin page, with a shortcut to
 * start a new one built around it.
 */
class PetLists extends Component
{
    public function __construct(public Pet $pet) {}

    public function shouldRender(): bool
    {
        return Auth::user()?->can('manage lists') === true;
    }

    public function render(): View|Closure|string
    {
        return view('components.review-lists.pet-lists', [
            'reviewLists' => $this->lists(),
        ]);
    }

    /**
     * @return Collection<int, ReviewList>
     */
    private function lists(): Collection
    {
        return ReviewList::query()
            ->involvingPet($this->pet->id)
            ->latest()
            ->limit(10)
            ->get(['id', 'ulid', 'title', 'sent_at', 'expires_at']);
    }
}
