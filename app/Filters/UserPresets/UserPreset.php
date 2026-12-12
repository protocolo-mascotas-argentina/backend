<?php

namespace App\Filters\UserPresets;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

interface UserPreset
{
    public function label(): string;

    public function key(): string;

    public function apply(Builder $query, Request $request): Builder;
}
