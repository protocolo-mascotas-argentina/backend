<?php

namespace App\View\Components\Reputation;

use App\Enums\ReputationLevel;
use App\Models\User;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * One paw in a medal colour next to a person's name, explained in a popover
 * on hover or tap. Strangers never see a restricted account as such; staff
 * screens pass `staff` to show it.
 */
class Badge extends Component
{
    public ?ReputationLevel $shown;

    public function __construct(
        public ?User $user = null,
        public ?ReputationLevel $level = null,
        public bool $staff = false,
        public string $size = 'sm',
    ) {
        $shown = $level ?? ($staff ? $user?->reputation_level : $user?->publicReputation());

        $this->shown = $shown !== null && ($shown->isPublic() || ($staff && $shown === ReputationLevel::Restricted))
            ? $shown
            : null;
    }

    public function shouldRender(): bool
    {
        return $this->shown !== null;
    }

    public function isRestricted(): bool
    {
        return $this->shown === ReputationLevel::Restricted;
    }

    public function colorClasses(): string
    {
        return match ($this->shown) {
            ReputationLevel::Bronze => 'text-[#B87333] ring-[#8a5526]/50',
            ReputationLevel::Silver => 'text-[#9CA3AF] ring-[#6b7280]/60',
            ReputationLevel::Gold => 'text-[#D4A017] ring-[#a67c10]/60',
            default => 'text-red-600 ring-red-700/40 dark:text-red-400',
        };
    }

    public function buttonClasses(): string
    {
        return match ($this->size) {
            'lg' => 'h-12 w-12',
            'md' => 'h-8 w-8',
            default => 'h-5 w-5',
        };
    }

    public function iconClasses(): string
    {
        return match ($this->size) {
            'lg' => 'h-7 w-7',
            'md' => 'h-5 w-5',
            default => 'h-3 w-3',
        };
    }

    public function render(): View|Closure|string
    {
        return view('components.reputation.badge');
    }
}
