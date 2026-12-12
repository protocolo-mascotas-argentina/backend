<?php

namespace App\View\Components\Pet\V2;

use App\Models\CaseReviewCompletion;
use App\Models\Pet;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\View\Component;

/**
 * Public credit on a lost pet's page: who went through every case of its
 * "Repaso caso por caso", the family first. Anyone sees it, guests too, to
 * honour the people behind a search and invite others to help. People show
 * with their public identity (UserAvatar), never their real name.
 */
class CaseReviewCredits extends Component
{
    /** @var Collection<int, CaseReviewCompletion> */
    public Collection $completions;

    public function __construct(public Pet $pet)
    {
        $lostPet = $pet->lostPet;

        $this->completions = $lostPet === null
            ? collect()
            : CaseReviewCompletion::query()
                ->where('lost_pet_id', $lostPet->id)
                ->with('user.profile.media')
                ->latest('completed_at')
                ->get()
                ->unique('user_id')
                ->sortByDesc(fn (CaseReviewCompletion $completion): array => [$completion->is_owner, $completion->completed_at->getTimestamp()])
                ->values();
    }

    public function shouldRender(): bool
    {
        return $this->completions->isNotEmpty();
    }

    public function render(): View|Closure|string
    {
        return view('components.pet.v2.case-review-credits');
    }
}
