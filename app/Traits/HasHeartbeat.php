<?php

namespace App\Traits;

use App\Contracts\Heartbeatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * Tracks owner activity on a pet post: `heartbeats` counts renewals, while
 * `last_heartbeat_at` records the last time the owner gave any sign of life.
 *
 * @see Heartbeatable
 */
trait HasHeartbeat
{
    public function initializeHasHeartbeat(): void
    {
        $this->mergeFillable(['heartbeats', 'last_heartbeat_at']);
        $this->mergeCasts([
            'heartbeats' => 'integer',
            'last_heartbeat_at' => 'datetime',
        ]);
    }

    public function registerHeartbeat(int $renewals = 0): static
    {
        if ($renewals > 0) {
            $this->heartbeats = ($this->heartbeats ?? 0) + $renewals;
        }

        $this->last_heartbeat_at = now();

        return $this;
    }

    public function recordHeartbeat(int $renewals = 0): void
    {
        $this->registerHeartbeat($renewals)->save();
    }

    public function lastHeartbeatAt(): ?Carbon
    {
        return $this->last_heartbeat_at ?? $this->created_at;
    }

    public function daysSinceLastHeartbeat(): ?int
    {
        $lastHeartbeatAt = $this->lastHeartbeatAt();

        return $lastHeartbeatAt === null ? null : (int) $lastHeartbeatAt->diffInDays(now());
    }

    /**
     * Posts whose owner has given no sign of life since the given moment.
     */
    public function scopeSilentSince(Builder $query, Carbon $threshold): Builder
    {
        return $query->where(function (Builder $query) use ($threshold): void {
            $query
                ->where('last_heartbeat_at', '<', $threshold)
                ->orWhere(function (Builder $query) use ($threshold): void {
                    $query->whereNull('last_heartbeat_at')->where('created_at', '<', $threshold);
                });
        });
    }
}
