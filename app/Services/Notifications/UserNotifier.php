<?php

namespace App\Services\Notifications;

use App\Enums\NotificationType;
use App\Models\User;
use App\Notifications\InAppNotification;
use App\Services\Push\PushGate;
use Illuminate\Support\Str;

/**
 * Single entry point for raising a bell notification. Honours the user's
 * per-type switch, so a disabled type never reaches the database. Once the
 * bell row exists, PushGate decides whether a device copy goes out too.
 */
class UserNotifier
{
    public function __construct(
        private readonly NotificationPreferences $preferences,
        private readonly PushGate $push,
    ) {}

    public function send(User $user, NotificationType $type, string $title, ?string $body = null, ?string $url = null): bool
    {
        if ($type->isGeneral()) {
            return false;
        }

        if (! $this->preferences->allows($user, $type)) {
            return false;
        }

        $notification = new InAppNotification($type, $title, $body, $url);
        $notification->id = (string) Str::uuid();

        $user->notify($notification);

        $this->push->forBell($user, $type, $notification->id, $title, $body, $url);

        return true;
    }
}
