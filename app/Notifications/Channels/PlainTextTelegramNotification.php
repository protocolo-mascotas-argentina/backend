<?php

namespace App\Notifications\Channels;

use Illuminate\Notifications\Notification;
use NotificationChannels\Telegram\TelegramBase;
use NotificationChannels\Telegram\TelegramMessage;

/**
 * Wraps a notification so its Telegram message goes out without a parse mode.
 */
class PlainTextTelegramNotification extends Notification
{
    public function __construct(public Notification $inner) {}

    public function toTelegram(object $notifiable): mixed
    {
        if (! method_exists($this->inner, 'toTelegram')) {
            return null;
        }

        $message = $this->inner->toTelegram($notifiable);

        if (is_string($message)) {
            $message = TelegramMessage::create($message);
        }

        return $message instanceof TelegramBase ? $message->normal() : $message;
    }
}
