<?php

namespace App\Filters\UserPresets;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class InactiveUsersPreset implements UserPreset
{
    public function label(): string
    {
        return 'Sin Actividad';
    }

    public function key(): string
    {
        return 'inactive';
    }

    public function apply(Builder $query, Request $request): Builder
    {
        return $query
            ->doesntHave('formSubmissions')
            ->doesntHave('lostPets')
            ->doesntHave('foundPets')
            ->doesntHave('seenPets')
            ->orderBy('created_at', 'asc');
    }
}
