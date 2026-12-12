<?php

namespace App\View\Components;

use App\Contracts\Heartbeatable;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class LastHeartbeat extends Component
{
    public function __construct(protected Heartbeatable $post)
    {
        //
    }

    public function render(): View|Closure|string
    {
        $lastHeartbeatAt = $this->post->lastHeartbeatAt();
        $days = $this->post->daysSinceLastHeartbeat();

        return view('components.last-heartbeat', [
            'lastHeartbeatAt' => $lastHeartbeatAt,
            'days' => $days,
            'badgeClasses' => $this->badgeClasses($days),
        ]);
    }

    /**
     * A case we heard about within the fortnight is warm; a month of silence is cold.
     */
    private function badgeClasses(?int $days): string
    {
        return match (true) {
            $days === null => 'bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-400',
            $days <= 14 => 'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400',
            $days <= 30 => 'bg-amber-100 dark:bg-amber-900/30 text-amber-700 dark:text-amber-400',
            default => 'bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400',
        };
    }
}
