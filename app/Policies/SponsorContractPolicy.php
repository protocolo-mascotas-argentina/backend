<?php

namespace App\Policies;

use App\Models\SponsorContract;
use App\Models\User;

class SponsorContractPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('manage sponsors') || $user->can('view sponsors');
    }

    public function view(User $user, SponsorContract $contract): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->can('manage sponsors');
    }

    public function update(User $user, SponsorContract $contract): bool
    {
        return $user->can('manage sponsors');
    }

    public function transition(User $user, SponsorContract $contract): bool
    {
        return $user->can('manage sponsors');
    }
}
