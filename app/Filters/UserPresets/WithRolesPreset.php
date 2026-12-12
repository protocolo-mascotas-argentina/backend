<?php

namespace App\Filters\UserPresets;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class WithRolesPreset implements UserPreset
{
    public function label(): string
    {
        return 'Con Rol Asignado';
    }

    public function key(): string
    {
        return 'with-roles';
    }

    public function apply(Builder $query, Request $request): Builder
    {
        return $query->whereHas('roles')->orderBy('name');
    }
}
