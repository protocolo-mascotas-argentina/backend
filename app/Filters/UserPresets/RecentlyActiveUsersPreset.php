<?php

namespace App\Filters\UserPresets;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class RecentlyActiveUsersPreset implements UserPreset
{
    public function label(): string
    {
        return 'Activos Recientes';
    }

    public function key(): string
    {
        return 'recently-active';
    }

    public function apply(Builder $query, Request $request): Builder
    {
        // Default to 24 hours if not provided
        $hours = $request->integer('hours', 24);

        return $query->where('last_seen', '>=', Carbon::now()->subHours($hours))
            ->orderByDesc('last_seen');
    }
}
