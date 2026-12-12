<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use NotificationChannels\Telegram\TelegramMessage;

/**
 * Partner cases are piling up waiting for a moderator.
 */
class ExchangeInboundBacklogTelegram extends Notification
{
    use Queueable;

    public function __construct(private int $held, private string $url) {}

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
            ->line('📥 *Casos de plataformas aliadas para revisar*')
            ->line($this->held.' casos encontrados esperan aprobación.')
            ->line($this->url);
    }
}
