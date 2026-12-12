<?php

namespace App\Contracts;

use App\Traits\HasHeartbeat;
use Illuminate\Support\Carbon;

/**
 * A pet post whose owner can show signs of life: renewing, paying, editing the
 * post, changing its status or checking their inbox. Tracks when we last heard
 * from them so stale cases can be spotted.
 * Implemented by {@see HasHeartbeat}.
 */
interface Heartbeatable
{
    /**
     * Stamp the heartbeat on the model without persisting it, optionally
     * bumping the renewal counter. Returns the model for chaining.
     */
    public function registerHeartbeat(int $renewals = 0): static;

    /**
     * Stamp the heartbeat and persist it.
     */
    public function recordHeartbeat(int $renewals = 0): void;

    /**
     * When we last heard from the owner, falling back to the post's creation.
     */
    public function lastHeartbeatAt(): ?Carbon;

    public function daysSinceLastHeartbeat(): ?int;
}
