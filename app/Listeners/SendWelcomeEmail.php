<?php

namespace App\Listeners;

use Illuminate\Auth\Events\Registered;

class SendWelcomeEmail
{
    /**
     * Create the event listener.
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event. The welcome email carries the verification link, so
     * accounts that arrive already verified (Google/Facebook) skip it.
     */
    public function handle(Registered $event): void
    {
        if ($event->user->hasVerifiedEmail()) {
            return;
        }

        $event->user->sendEmailVerificationNotification();
    }
}
