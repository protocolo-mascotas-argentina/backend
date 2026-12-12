<?php

namespace App\Policies;

use App\Models\Sponsor;
use App\Models\User;

/**
 * Commercial sponsorship data is administrative. Moderators may look at
 * sponsors and their status so they can flag content, but only holders of
 * `manage sponsors` may touch the agreement itself.
 */
class SponsorPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('manage sponsors') || $user->can('view sponsors');
    }

    public function view(User $user, Sponsor $sponsor): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->can('manage sponsors');
    }

    public function update(User $user, Sponsor $sponsor): bool
    {
        return $user->can('manage sponsors');
    }

    public function verify(User $user, Sponsor $sponsor): bool
    {
        return $user->can('manage sponsors');
    }

    public function suspend(User $user, Sponsor $sponsor): bool
    {
        return $user->can('manage sponsors');
    }

    /**
     * Contact details, agreed amounts and internal notes.
     */
    public function viewCommercialData(User $user, Sponsor $sponsor): bool
    {
        return $user->can('manage sponsors');
    }
}
