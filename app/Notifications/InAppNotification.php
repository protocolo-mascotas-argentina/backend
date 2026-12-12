<?php

namespace App\Notifications;

use App\Enums\NotificationType;
use Illuminate\Notifications\Notification;

/**
 * Generic bell notification. The payload is deliberately flat so the feed can
 * render any type without knowing which listener produced it.
 */
class InAppNotification extends Notification
{
    public function __construct(
        public readonly NotificationType $notificationType,
        public readonly string $title,
        public readonly ?string $body = null,
        public readonly ?string $url = null,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array{type: string, title: string, body: ?string, url: ?string}
     */
    public function toDatabase(object $notifiable): array
    {
        return [
            'type' => $this->notificationType->value,
            'title' => $this->title,
            'body' => $this->body,
            'url' => $this->url,
        ];
    }
}
