<?php

namespace App\View\Components\Pet\V2;

use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\View\Component;
use Spatie\Activitylog\Models\Activity;

class ActivityLog extends Component
{
    public bool $canView;

    /**
     * @param  Collection<int, Activity>  $activities
     */
    public function __construct(
        public Collection $activities,
        public bool $isOwner = false,
    ) {
        $user = auth()->user();

        $this->canView = $isOwner
            || ($user?->can('edit pet') ?? false)
            || ($user?->can('system') ?? false);
    }

    public function render(): View|Closure|string
    {
        return view('components.pet.v2.activity-log');
    }
}
