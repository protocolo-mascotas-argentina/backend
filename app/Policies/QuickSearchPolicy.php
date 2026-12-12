<?php

namespace App\Policies;

use App\Models\QuickSearch;
use App\Models\User;

/**
 * A search belongs to whoever ran it; staff can review any.
 */
class QuickSearchPolicy
{
    public function view(User $user, QuickSearch $search): bool
    {
        return $search->user_id === $user->getKey() || $user->can('system');
    }

    /**
     * Only the searcher rates the results.
     */
    public function rate(User $user, QuickSearch $search): bool
    {
        return $search->user_id === $user->getKey();
    }
}
