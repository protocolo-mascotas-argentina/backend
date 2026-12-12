<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * A pair a moderator rescued from "Repaso caso por caso": the engine scored it
 * low, often because of a data error, but someone looked at the photos and
 * thought it worth a closer look. It is listed as if it cleared the match
 * threshold, whatever its score; a rescan may change the score, never the
 * rescue.
 *
 * @property Carbon|null $rescued_at
 * @property int|null $rescued_by_user_id
 */
trait RescuedByHumans
{
    public function isRescued(): bool
    {
        return $this->rescued_at !== null;
    }

    /**
     * Pairs at or above the given match, plus every rescued pair.
     */
    public function scopeMatchingAtLeast(Builder $query, float $minimumMatch): Builder
    {
        return $query->where(fn (Builder $query) => $query
            ->where('match', '>=', $minimumMatch)
            ->orWhereNotNull('rescued_at'));
    }
}
