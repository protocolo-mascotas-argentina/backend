<?php

namespace App\Listeners;

use App\Http\Controllers\PushSubscriptionsController;
use App\Models\User;
use Illuminate\Auth\Events\Logout;

/**
 * Shared phones: logging out drops this device's subscription, found through
 * the endpoint the session remembered when the person subscribed. The page
 * also unsubscribes the browser side before the logout form is sent.
 */
class ForgetPushSubscriptionOnLogout
{
    public function handle(Logout $event): void
    {
        $user = $event->user;

        if (! $user instanceof User || ! app()->bound('session')) {
            return;
        }

        $endpoint = session()->pull(PushSubscriptionsController::SESSION_ENDPOINT);

        if (is_string($endpoint) && $endpoint !== '') {
            $user->deletePushSubscription($endpoint);
        }
    }
}
