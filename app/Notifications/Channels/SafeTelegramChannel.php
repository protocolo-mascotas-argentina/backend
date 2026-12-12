<?php

namespace App\Notifications\Channels;

use Illuminate\Notifications\Notification;
use NotificationChannels\Telegram\Exceptions\CouldNotSendNotification;
use NotificationChannels\Telegram\TelegramChannel;

/**
 * Telegram alerts are sent inline from web requests and commands, so a
 * rejected message must never take the caller down with it. When Telegram
 * cannot parse the Markdown (user text with an unpaired `_` or `*`) the
 * message is resent as plain text; any other failure is reported and dropped.
 */
class SafeTelegramChannel extends TelegramChannel
{
    /**
     * @return array<string|int, mixed>|null
     */
    public function send(mixed $notifiable, Notification $notification): ?array
    {
        try {
            return parent::send($notifiable, $notification);
        } catch (CouldNotSendNotification $exception) {
            if (! self::isMarkdownRejection($exception)) {
                report($exception);

                return null;
            }

            logger()->warning('Telegram rejected the Markdown; resending as plain text', [
                'notification' => $notification::class,
                'error' => $exception->getMessage(),
            ]);
        }

        try {
            return parent::send($notifiable, new PlainTextTelegramNotification($notification));
        } catch (CouldNotSendNotification $exception) {
            report($exception);

            return null;
        }
    }

    private static function isMarkdownRejection(CouldNotSendNotification $exception): bool
    {
        return str_contains($exception->getMessage(), "can't parse entities");
    }
}
