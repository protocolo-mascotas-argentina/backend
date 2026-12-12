<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use NotificationChannels\Telegram\TelegramMessage;

/**
 * Weekly Sunday prayers list broadcast to the community Telegram channel.
 */
class WeeklyPrayersBroadcast extends Notification
{
    use Queueable;

    public function __construct(public string $prayersText) {}

    public function via(object $notifiable): array
    {
        return ['telegram'];
    }

    public function toTelegram(object $notifiable): TelegramMessage
    {
        $message = TelegramMessage::create()->content($this->prayersText);

        $topicId = config('services.telegram-bot-api.channel_topic_id');
        if ($topicId) {
            $message->options(['message_thread_id' => (int) $topicId]);
        }

        return $message;
    }
}
