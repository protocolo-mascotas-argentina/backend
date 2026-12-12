<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Zone;

class ZonePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('manage sponsors') || $user->can('view sponsors');
    }

    public function create(User $user): bool
    {
        return $user->can('manage sponsors');
    }

    public function update(User $user, Zone $zone): bool
    {
        return $user->can('manage sponsors');
    }
}
