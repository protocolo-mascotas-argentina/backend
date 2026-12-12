<?php

namespace App\Notifications;

use App\Enums\PushDeliveryStatus;
use App\Models\PushDelivery;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;
use Throwable;

/**
 * The device copy of a bell item, decided by PushGate. Tapping it goes
 * through push.open, which counts the tap, marks the bell item read and
 * forwards to the item's own link.
 */
class PushNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public function __construct(
        public readonly int $deliveryId,
        public readonly string $title,
        public readonly ?string $body = null,
    ) {}

    /**
     * @return array<int, class-string>
     */
    public function via(object $notifiable): array
    {
        return [WebPushChannel::class];
    }

    public function shouldSend(object $notifiable, string $channel): bool
    {
        return PushDelivery::query()->whereKey($this->deliveryId)->exists();
    }

    public function toWebPush(object $notifiable, Notification $notification): WebPushMessage
    {
        $delivery = PushDelivery::query()->findOrFail($this->deliveryId);

        $message = (new WebPushMessage)
            ->title($this->title)
            ->icon('/android-icon-192x192.png')
            ->lang('es-AR')
            ->tag($delivery->tag)
            ->renotify()
            ->data([
                'url' => route('push.open', $delivery),
                'delivery' => $delivery->id,
            ])
            ->options(['TTL' => 60 * 60 * 24, 'urgency' => 'high', 'topic' => substr(sha1($delivery->tag), 0, 32)]);

        if (filled($this->body)) {
            $message->body((string) $this->body);
        }

        return $message;
    }

    /**
     * A job that dies before any push service answers (bad VAPID keys, no
     * network) still leaves the delivery saying why.
     */
    public function failed(Throwable $exception): void
    {
        PushDelivery::query()->whereKey($this->deliveryId)->update([
            'status' => PushDeliveryStatus::Failed,
            'failure_reason' => PushDelivery::shortReason(class_basename($exception).': '.$exception->getMessage()),
        ]);
    }
}
