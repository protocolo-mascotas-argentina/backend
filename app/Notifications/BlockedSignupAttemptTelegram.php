<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use NotificationChannels\Telegram\TelegramMessage;

/**
 * An email or social account on the ban list tried to sign up, link a login,
 * change an email or reset a password.
 */
class BlockedSignupAttemptTelegram extends Notification
{
    use Queueable;

    public function __construct(private string $channel, private ?string $maskedEmail, private ?string $ip) {}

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
            ->line('⛔ *Intento bloqueado por la lista de bloqueo*')
            ->line('Por: '.$this->channel)
            ->line('Email: '.($this->maskedEmail ?: '—'))
            ->line('IP: '.($this->ip ?: '—'));
    }
}
