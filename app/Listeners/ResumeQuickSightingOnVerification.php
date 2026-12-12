<?php

namespace App\Listeners;

use App\Models\User;
use App\Services\QuickSighting\GuestSightingClaim;
use Illuminate\Auth\Events\Verified;

/**
 * The verification email is often opened on another device. Bring the sighter
 * back to the search their sighting started instead of the home page.
 */
class ResumeQuickSightingOnVerification
{
    public function __construct(private GuestSightingClaim $claim) {}

    public function handle(Verified $event): void
    {
        if (! $event->user instanceof User || ! request()->hasSession() || request()->session()->has('url.intended')) {
            return;
        }

        $quickSightseeing = $this->claim->recentlyClaimed($event->user);

        if ($quickSightseeing === null) {
            return;
        }

        request()->session()->put('url.intended', route('submissions.complete', ['token' => $quickSightseeing->formSubmission->event_id]));
    }
}
