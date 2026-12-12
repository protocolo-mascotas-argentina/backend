<?php

namespace App\Services\Extension;

use App\Enums\PhotoLookupStatus;
use App\Models\PhotoLookup;
use App\Models\QuickSearch;
use App\Models\User;

/**
 * The browser extension's free daily credits: every search it starts (a photo
 * search, or the Buscador half of a post analysis) uses one, up to
 * `biz.extension.daily_free_credits` per calendar day.
 *
 * It is a pool of its own: a search it covers never touches the site's
 * allowances, and is marked on its row (`free_allowance`) so those
 * allowances skip it. With the day's credits spent, extension searches fall
 * back to the site's allowances.
 *
 * Usage is read back from the rows themselves, so what gives a search back on
 * the web gives the credit back here too: a photo search that fails or sees no
 * pet, or a Buscador search that ran no AI, is not counted.
 */
class ExtensionAllowance
{
    public const KEY = 'extension';

    public function dailyCredits(): int
    {
        return max(0, (int) config('biz.extension.daily_free_credits', 6));
    }

    public function used(User $user): int
    {
        $today = [now()->startOfDay(), now()->endOfDay()];

        $lookups = PhotoLookup::query()
            ->where('user_id', $user->getKey())
            ->where('free_allowance', self::KEY)
            ->whereBetween('created_at', $today)
            ->whereIn('status', [PhotoLookupStatus::Queued->value, PhotoLookupStatus::Running->value, PhotoLookupStatus::Completed->value])
            ->count();

        $searches = QuickSearch::query()
            ->where('user_id', $user->getKey())
            ->where('free_allowance', self::KEY)
            ->whereBetween('created_at', $today)
            ->count();

        return $lookups + $searches;
    }

    public function remaining(User $user): int
    {
        return max(0, $this->dailyCredits() - $this->used($user));
    }

    /**
     * Whether the next search can use a free credit.
     */
    public function covers(User $user): bool
    {
        return $this->remaining($user) > 0;
    }
}
