<?php

namespace App\Services\Renewal;

use App\Models\FoundPet;
use App\Models\LostPet;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Resolves how long a post is renewed for.
 *
 * Found pets get a fixed window. Lost pets get a window that widens with the
 * age of the post, so long-running searches don't have to be renewed as often.
 */
class PostRenewalService
{
    public function daysFor(Model $post): int
    {
        if ($post instanceof FoundPet) {
            return (int) config('biz.renewal.found_days');
        }

        if ($post instanceof LostPet) {
            return $this->daysForAge($this->ageInDays($post));
        }

        return $this->defaultDays();
    }

    public function nextExpiryFor(Model $post): Carbon
    {
        return now()->addDays($this->daysFor($post));
    }

    /**
     * Human readable window, e.g. "15 días".
     */
    public function windowLabelFor(Model $post): string
    {
        $days = $this->daysFor($post);

        return $days.' '.($days === 1 ? 'día' : 'días');
    }

    public function daysForAge(int $ageInDays): int
    {
        /** @var array<int, array{max_age_days: int|null, days: int}> $bands */
        $bands = config('biz.renewal.lost_bands', []);

        foreach ($bands as $band) {
            if ($band['max_age_days'] === null || $ageInDays < $band['max_age_days']) {
                return (int) $band['days'];
            }
        }

        return $this->defaultDays();
    }

    protected function ageInDays(LostPet $post): int
    {
        if ($post->created_at === null) {
            return 0;
        }

        return (int) max(0, $post->created_at->diffInDays(now()));
    }

    protected function defaultDays(): int
    {
        return (int) config('biz.renewal.default_days');
    }
}
