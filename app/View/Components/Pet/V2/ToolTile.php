<?php

namespace App\View\Components\Pet\V2;

use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class ToolTile extends Component
{
    private const PALETTE = [
        'indigo' => 'bg-indigo-500/10 text-indigo-600 hover:bg-indigo-500/20 dark:text-indigo-300',
        'blue' => 'bg-blue-500/10 text-blue-600 hover:bg-blue-500/20 dark:text-blue-300',
        'amber' => 'bg-amber-500/10 text-amber-600 hover:bg-amber-500/20 dark:text-amber-300',
        'orange' => 'bg-orange-500/10 text-orange-600 hover:bg-orange-500/20 dark:text-orange-300',
        'pink' => 'bg-pink-500/10 text-pink-600 hover:bg-pink-500/20 dark:text-pink-300',
        'emerald' => 'bg-emerald-500/10 text-emerald-600 hover:bg-emerald-500/20 dark:text-emerald-300',
        'purple' => 'bg-purple-500/10 text-purple-600 hover:bg-purple-500/20 dark:text-purple-300',
        'rose' => 'bg-rose-500/10 text-rose-600 hover:bg-rose-500/20 dark:text-rose-300',
    ];

    public string $classes;

    public function __construct(
        public string $label,
        public string $color = 'indigo',
        public ?string $href = null,
        public string $type = 'link',
        public ?string $hint = null,
    ) {
        $this->classes = $type === 'disabled'
            ? 'cursor-not-allowed bg-base-200 text-base-content/40'
            : self::PALETTE[$color] ?? self::PALETTE['indigo'];
    }

    public function render(): View|Closure|string
    {
        return view('components.pet.v2.tool-tile');
    }
}
