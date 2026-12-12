<?php

namespace App\Filters\UserPresets;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class RecentUsersPreset implements UserPreset
{
    public function label(): string
    {
        return 'Recientes';
    }

    public function key(): string
    {
        return 'recent';
    }

    public function apply(Builder $query, Request $request): Builder
    {
        return $query->orderByDesc('created_at');
    }
}
