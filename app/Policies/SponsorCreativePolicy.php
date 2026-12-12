<?php

namespace App\Policies;

use App\Models\SponsorCreative;
use App\Models\User;

class SponsorCreativePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('manage sponsors') || $user->can('view sponsors');
    }

    public function create(User $user): bool
    {
        return $user->can('manage sponsors');
    }

    public function update(User $user, SponsorCreative $creative): bool
    {
        return $user->can('manage sponsors');
    }

    public function approve(User $user, SponsorCreative $creative): bool
    {
        return $user->can('manage sponsors');
    }
}
