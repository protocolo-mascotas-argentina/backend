<?php

namespace App\Filters\UserPresets;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class TopContributorsPreset implements UserPreset
{
    public function label(): string
    {
        return 'Top Colaboradores';
    }

    public function key(): string
    {
        return 'top-contributors';
    }

    /**
     * Relies on the caller having applied `withCount` for the post relations;
     * adding it here too would duplicate the aliases and make the order clause ambiguous.
     */
    public function apply(Builder $query, Request $request): Builder
    {
        return $query
            ->orderByDesc('form_submissions_count')
            ->orderByDesc('lost_pets_count')
            ->orderByDesc('found_pets_count');
    }
}
