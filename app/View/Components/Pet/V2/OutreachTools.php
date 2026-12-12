<?php

namespace App\View\Components\Pet\V2;

use App\Models\OutreachPlan;
use App\Models\Pet;
use App\Utils\Enums\OutreachTargetStatus;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * Moderator shortcut on the pet profile: builds the outreach plan of this case
 * from the group directory, or jumps to the plan already curated for it.
 */
class OutreachTools extends Component
{
    public ?OutreachPlan $plan;

    public bool $hasCasePost;

    public function __construct(public Pet $pet)
    {
        $this->plan = OutreachPlan::query()
            ->withCount([
                'targets',
                'targets as published_targets_count' => fn ($query) => $query->where('status', OutreachTargetStatus::PUBLISHED->value),
            ])
            ->where('pet_id', $pet->id)
            ->first();

        $this->hasCasePost = $pet->getCasePost() !== null;
    }

    public function hasPlan(): bool
    {
        return $this->plan !== null;
    }

    public function render(): View|Closure|string
    {
        return view('components.pet.v2.outreach-tools');
    }
}
