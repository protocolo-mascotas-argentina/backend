<?php

namespace App\Services\Push;

use App\Enums\NotificationType;
use App\Enums\PushDeliveryStatus;
use App\Models\Conversation;
use App\Models\PushDelivery;
use App\Models\User;
use App\Notifications\PushNotification;
use App\Services\Notifications\NotificationPreferences;
use App\Settings\PushSettings;

/**
 * Decides whether a bell item (or an inbox message) also goes to the person's
 * devices. Every rule lives here: the switch, the VAPID keys, the type and
 * mute choices, the hourly cap and the collapse tag. Sending itself is a
 * queued PushNotification so the bell write never waits on push services.
 */
class PushGate
{
    public function __construct(
        private readonly PushSettings $settings,
        private readonly NotificationPreferences $preferences,
    ) {}

    /**
     * Staff (permission system) can try push while the switch is off.
     */
    public function isAvailableFor(?User $user): bool
    {
        if (! $user instanceof User || ! $this->isConfigured()) {
            return false;
        }

        return $this->settings->enabled || $user->can('system');
    }

    public function isConfigured(): bool
    {
        return filled(config('webpush.vapid.public_key')) && filled(config('webpush.vapid.private_key'));
    }

    public function publicKey(): ?string
    {
        $key = config('webpush.vapid.public_key');

        return is_string($key) && $key !== '' ? $key : null;
    }

    /**
     * Copies a bell item that was just written. The tag is per type and
     * target, so a newer push about the same thing replaces the older one.
     */
    public function forBell(User $user, NotificationType $type, string $notificationId, string $title, ?string $body, ?string $url): ?PushDelivery
    {
        if (! $this->preferences->wantsPush($user, $type)) {
            return null;
        }

        return $this->deliver($user, $type, $notificationId, $title, $body, $url, $this->tagFor($type, $url));
    }

    /**
     * Inbox messages never reach the bell, so they push on their own. The text
     * stays generic: a message may carry contact details and lock screens are
     * public.
     */
    public function forInboxMessage(User $user, Conversation $conversation): ?PushDelivery
    {
        $type = NotificationType::PostMessage;

        if (! $this->preferences->wantsPush($user, $type)) {
            return null;
        }

        return $this->deliver(
            $user,
            $type,
            null,
            'Tenés un mensaje nuevo',
            'Abrilo en tu bandeja de Misión Mascota.',
            route('inbox.show', $conversation),
            'msg-'.$conversation->id,
        );
    }

    /**
     * A test push for the admin panel; skips preferences and the cap.
     */
    public function sendTest(User $user): ?PushDelivery
    {
        if (! $this->isConfigured() || ! $user->pushSubscriptions()->exists()) {
            return null;
        }

        $delivery = $this->record($user, NotificationType::Announcement, null, route('notifications.index'), 'test-'.$user->id, PushDeliveryStatus::Queued);

        $user->notify(new PushNotification($delivery->id, 'Prueba de avisos al celular', 'Si ves esto, los avisos llegan a este dispositivo.'));

        return $delivery;
    }

    private function deliver(User $user, NotificationType $type, ?string $notificationId, string $title, ?string $body, ?string $url, string $tag): ?PushDelivery
    {
        if (! $this->isAvailableFor($user) || ! $user->pushSubscriptions()->exists()) {
            return null;
        }

        if ($this->sentLastHour($user) >= max(0, $this->settings->hourlyCap)) {
            return $this->record($user, $type, $notificationId, $url, $tag, PushDeliveryStatus::Capped);
        }

        $delivery = $this->record($user, $type, $notificationId, $url, $tag, PushDeliveryStatus::Queued);

        $user->notify(new PushNotification($delivery->id, $title, $body));

        return $delivery;
    }

    private function sentLastHour(User $user): int
    {
        return PushDelivery::query()
            ->where('user_id', $user->id)
            ->whereIn('status', PushDeliveryStatus::countedForCap())
            ->where('created_at', '>=', now()->subHour())
            ->count();
    }

    private function record(User $user, NotificationType $type, ?string $notificationId, ?string $url, string $tag, PushDeliveryStatus $status): PushDelivery
    {
        return PushDelivery::query()->create([
            'user_id' => $user->id,
            'notification_id' => $notificationId,
            'type' => $type,
            'tag' => $tag,
            'url' => $url,
            'status' => $status,
        ]);
    }

    private function tagFor(NotificationType $type, ?string $url): string
    {
        $target = $url === null ? 'none' : (parse_url($url, PHP_URL_PATH) ?: $url);

        return $type->value.'-'.substr(sha1((string) $target), 0, 12);
    }
}
