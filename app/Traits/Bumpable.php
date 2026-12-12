<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * Keeps `bumped_at`, the recency the public wall sorts by. It starts at the
 * publication date and moves forward on every event that makes a case relevant
 * again — a renewal, a reactivation or an "apoyo solidario".
 */
trait Bumpable
{
    public function initializeBumpable(): void
    {
        $this->mergeFillable(['bumped_at']);
        $this->mergeCasts(['bumped_at' => 'datetime']);
    }

    public static function bootBumpable(): void
    {
        static::creating(function (self $model): void {
            $model->bumped_at ??= now();
        });
    }

    /**
     * Move the post back to the top of the wall.
     */
    public function bump(): static
    {
        $this->bumped_at = now();

        return $this;
    }

    public function recordBump(): void
    {
        $this->bump()->save();
    }

    public function bumpedAt(): ?Carbon
    {
        return $this->bumped_at ?? $this->created_at;
    }

    /**
     * Newest first, counting renewals and supports as "new".
     */
    public function scopeLatestBumped(Builder $query): Builder
    {
        return $query->orderByDesc('bumped_at')->orderByDesc('id');
    }
}
