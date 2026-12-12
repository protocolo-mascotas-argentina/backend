<?php

namespace App\Policies;

use App\Models\PhotoLookup;
use App\Models\User;

/**
 * A search and its photos belong to whoever ran it; staff can review any.
 */
class PhotoLookupPolicy
{
    public function view(User $user, PhotoLookup $lookup): bool
    {
        return $lookup->user_id === $user->getKey() || $user->can('system');
    }

    /**
     * Turning the search into a report is the searcher's call alone.
     */
    public function handoff(User $user, PhotoLookup $lookup): bool
    {
        return $lookup->user_id === $user->getKey();
    }
}
