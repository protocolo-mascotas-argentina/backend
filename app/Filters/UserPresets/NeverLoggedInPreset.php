<?php

namespace App\Filters\UserPresets;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class NeverLoggedInPreset implements UserPreset
{
    public function label(): string
    {
        return 'Registrados sin ingreso';
    }

    public function key(): string
    {
        return 'never-logged-in';
    }

    public function apply(Builder $query, Request $request): Builder
    {
        return $query
            ->whereNull('last_seen')
            ->orderBy('created_at', 'asc');
    }
}
