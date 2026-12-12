<?php

namespace App\Policies;

use App\Models\Gathering;
use App\Models\User;

class GatheringPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(?User $user): bool
    {
        // Public directory - anyone can view
        return true;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(?User $user, Gathering $gathering): bool
    {
        // Public profiles - anyone can view
        return true;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        // Any authenticated user can create a gathering
        return true;
    }

    /**
     * Determine whether the user can manage the gathering (edit, update, members).
     */
    public function manageGathering(User $user, Gathering $gathering): bool
    {
        // User must be an admin of this gathering
        return $gathering->isAdmin($user);
    }

    /**
     * Whether the user may set up how the gathering shares our Instagram
     * posts: its admins, and staff who agreed it with them.
     */
    public function manageInstagram(User $user, Gathering $gathering): bool
    {
        return $gathering->isAdmin($user) || $user->can('system');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Gathering $gathering): bool
    {
        // User must be an admin of this gathering
        return $gathering->isAdmin($user);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Gathering $gathering): bool
    {
        // User must be an admin OR have system permission
        return $gathering->isAdmin($user) || $user->can('system');
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Gathering $gathering): bool
    {
        // User must be an admin OR have system permission
        return $gathering->isAdmin($user) || $user->can('system');
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Gathering $gathering): bool
    {
        // Only system admins can force delete
        return $user->can('system');
    }

    /**
     * Determine whether the user can verify gatherings.
     */
    public function verify(User $user): bool
    {
        // Only system admins can verify
        return $user->can('system');
    }

    /**
     * Determine whether the user can assign a gathering to help with a lost pet.
     */
    public function assignToLostPet(User $user, Gathering $gathering): bool
    {
        // User must be an admin of the gathering
        return $gathering->isAdmin($user);
    }

    /**
     * Determine whether the user can remove a gathering assignment from a lost pet.
     */
    public function removeFromLostPet(User $user, Gathering $gathering): bool
    {
        // User must be an admin of the gathering
        return $gathering->isAdmin($user);
    }

    /**
     * Determine whether the user can update a gathering-lost pet assignment.
     */
    public function updateAssignment(User $user, Gathering $gathering): bool
    {
        // User must be an admin of the gathering
        return $gathering->isAdmin($user);
    }
}
