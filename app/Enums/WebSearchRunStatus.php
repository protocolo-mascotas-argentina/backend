<?php

namespace App\Enums;

use App\Models\WebSearchRun;

/**
 * Lifecycle of a single web-search execution recorded in {@see WebSearchRun}.
 */
enum WebSearchRunStatus: string
{
    case Running = 'running';
    case Completed = 'completed';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Running => 'En curso',
            self::Completed => 'Completada',
            self::Failed => 'Fallida',
        };
    }

    /**
     * daisyUI badge tone used to colour this status across admin panels.
     */
    public function badgeClass(): string
    {
        return match ($this) {
            self::Running => 'dui-badge-warning',
            self::Completed => 'dui-badge-success',
            self::Failed => 'dui-badge-error',
        };
    }
}
