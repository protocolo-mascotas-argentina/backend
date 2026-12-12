<?php

namespace App\Services\PhotoLookup;

use App\Enums\PhotoLookupStatus;
use App\Models\PhotoLookup;
use App\Models\User;

/**
 * Monthly allowance of "buscar por foto" searches, counted per calendar month.
 * Searches the browser extension's own daily credits paid for are left out.
 *
 * Only completed searches count; one that failed or found no animal in the
 * photos is free. Staff with the `system` permission are never limited.
 */
class PhotoLookupQuota
{
    public function limit(): int
    {
        return max(1, (int) config('biz.photo_lookup.monthly_limit', 2));
    }

    public function isExempt(User $user): bool
    {
        return $user->can('system');
    }

    public function used(User $user): int
    {
        return PhotoLookup::query()
            ->where('user_id', $user->getKey())
            ->whereNull('free_allowance')
            ->countedInMonth(now())
            ->count();
    }

    /**
     * Searches left this month; null when the user is not limited.
     */
    public function remaining(User $user): ?int
    {
        if ($this->isExempt($user)) {
            return null;
        }

        return max(0, $this->limit() - $this->used($user));
    }

    /**
     * Searches still running are held against the allowance, so a burst of
     * submits cannot slip past the limit before the first one completes.
     */
    public function allows(User $user): bool
    {
        $remaining = $this->remaining($user);

        if ($remaining === null) {
            return true;
        }

        $inFlight = PhotoLookup::query()
            ->where('user_id', $user->getKey())
            ->whereNull('free_allowance')
            ->whereIn('status', [PhotoLookupStatus::Queued->value, PhotoLookupStatus::Running->value])
            ->count();

        return $remaining - $inFlight > 0;
    }
}
