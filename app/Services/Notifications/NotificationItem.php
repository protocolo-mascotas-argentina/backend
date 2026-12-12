<?php

namespace App\Services\Notifications;

use App\Enums\NotificationType;
use Carbon\CarbonInterface;

/**
 * One row of the bell feed, regardless of whether it came from the personal
 * `notifications` table or from a shared general notification.
 */
class NotificationItem
{
    public function __construct(
        public readonly string $id,
        public readonly NotificationType $type,
        public readonly string $title,
        public readonly ?string $body,
        public readonly ?string $url,
        public readonly CarbonInterface $createdAt,
        public readonly bool $isRead,
        public readonly bool $isGeneral,
    ) {}

    /**
     * @return array{id: string, type: string, icon: string, title: string, body: ?string, url: ?string, open_url: string, read_url: string, created_at: string, created_for_humans: string, is_read: bool, is_general: bool}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type->value,
            'icon' => $this->type->icon(),
            'title' => $this->title,
            'body' => $this->body,
            'url' => $this->url,
            'open_url' => route('notifications.open', ['notification' => $this->id]),
            'read_url' => route('notifications.read', ['notification' => $this->id]),
            'created_at' => $this->createdAt->toIso8601String(),
            'created_for_humans' => $this->createdAt->diffForHumans(),
            'is_read' => $this->isRead,
            'is_general' => $this->isGeneral,
        ];
    }
}
