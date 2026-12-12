<?php

namespace App\Listeners;

use App\Models\User;
use App\Services\QuickSighting\GuestSightingClaim;
use Illuminate\Auth\Events\Login;

/**
 * A guest who reported a quick sighting and then logs in or signs up in the
 * same browser takes the sighting with them, and its search starts right away
 * (while a new account still goes through the signup step).
 */
class ClaimQuickSightingOnLogin
{
    public function __construct(private GuestSightingClaim $claim) {}

    public function handle(Login $event): void
    {
        if (! $event->user instanceof User) {
            return;
        }

        $this->claim->claim(request(), $event->user);
    }
}
