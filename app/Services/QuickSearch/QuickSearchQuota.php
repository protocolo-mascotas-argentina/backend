<?php

namespace App\Services\QuickSearch;

use App\Models\QuickSearch;
use App\Models\User;

/**
 * Daily allowance of "Búsqueda rápida" and monthly allowance of searches with
 * a photo. Only a fresh search that ran the parser counts: reopening,
 * refining, a cached repeat or a simplified (fallback) search are free, and so
 * is one the browser extension's own daily credits paid for. Staff
 * with the `system` permission are never limited.
 */
class QuickSearchQuota
{
    public function dailyLimit(): int
    {
        return max(1, (int) config('biz.quick_search.daily_limit', 3));
    }

    public function photoMonthlyLimit(): int
    {
        return max(0, (int) config('biz.quick_search.photo_monthly_limit', 10));
    }

    public function isExempt(User $user): bool
    {
        return $user->can('system');
    }

    /**
     * Searches left today; null when the user is not limited.
     */
    public function remaining(User $user): ?int
    {
        if ($this->isExempt($user)) {
            return null;
        }

        $used = QuickSearch::query()->where('user_id', $user->getKey())->whereNull('free_allowance')->chargedOn(now())->count();

        return max(0, $this->dailyLimit() - $used);
    }

    /**
     * Photo searches left this month; null when the user is not limited.
     */
    public function photosRemaining(User $user): ?int
    {
        if ($this->isExempt($user)) {
            return null;
        }

        $used = QuickSearch::query()
            ->where('user_id', $user->getKey())
            ->whereNull('free_allowance')
            ->whereNotNull('image_path')
            ->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])
            ->count();

        return max(0, $this->photoMonthlyLimit() - $used);
    }

    /**
     * Whether this text can be searched now. With the allowance spent, a text
     * already parsed today still goes through, since repeating it is free.
     */
    public function allows(User $user, string $text): bool
    {
        $remaining = $this->remaining($user);

        return $remaining === null
            || $remaining > 0
            || QueryParser::isCached($text);
    }

    public function allowsPhoto(User $user): bool
    {
        $remaining = $this->photosRemaining($user);

        return $remaining === null || $remaining > 0;
    }
}
