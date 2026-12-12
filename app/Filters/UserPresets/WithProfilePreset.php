<?php

namespace App\Filters\UserPresets;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class WithProfilePreset implements UserPreset
{
    public function label(): string
    {
        return 'Con Perfil';
    }

    public function key(): string
    {
        return 'with-profile';
    }

    public function apply(Builder $query, Request $request): Builder
    {
        return $query->whereHas('profile')->orderBy('name');
    }
}
