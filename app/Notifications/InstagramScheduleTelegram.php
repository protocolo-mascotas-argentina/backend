<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use NotificationChannels\Telegram\TelegramMessage;

/**
 * Something in the Instagram posting queue needs staff: a failed post, the
 * queue pausing itself, or cases left waiting past their time.
 */
class InstagramScheduleTelegram extends Notification
{
    use Queueable;

    public function __construct(private string $title, private string $body, private string $url) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['telegram'];
    }

    public function toTelegram(object $notifiable): TelegramMessage
    {
        return TelegramMessage::create()
            ->line($this->title)
            ->line($this->body)
            ->line($this->url);
    }
}
