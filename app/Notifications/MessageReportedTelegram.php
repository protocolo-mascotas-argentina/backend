<?php

namespace App\Notifications;

use App\Models\MessageReport;
use App\Utils\Telegram\TelegramMarkdown;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use NotificationChannels\Telegram\TelegramMessage;

class MessageReportedTelegram extends Notification
{
    use Queueable;

    public function __construct(public MessageReport $report) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['telegram'];
    }

    public function toTelegram(object $notifiable): TelegramMessage
    {
        $message = $this->report->message;

        return TelegramMessage::create()
            ->line('🚩 *Mensaje reportado*')
            ->line('👤 *Autor:* '.TelegramMarkdown::escape($message->authorNameFor()))
            ->lineIf(filled($this->report->reason), '📝 *Motivo:* '.TelegramMarkdown::escape($this->report->reason))
            ->line('💭 *Mensaje:*')
            ->line(TelegramMarkdown::escape($message->body))
            ->button('Revisar', $message->conversation_id !== null
                ? route('admin.messages.show', $message->conversation_id)
                : route('admin.messages.index'));
    }
}
