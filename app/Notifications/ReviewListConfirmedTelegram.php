<?php

namespace App\Notifications;

use App\Models\ReviewListEntry;
use App\Models\ReviewListRecipient;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use NotificationChannels\Telegram\TelegramMessage;

/**
 * A family said "es mi mascota" about a pair of a review list: worth the
 * team's eyes right away.
 */
class ReviewListConfirmedTelegram extends Notification
{
    use Queueable;

    public function __construct(
        public ReviewListRecipient $recipient,
        public ReviewListEntry $entry,
        public bool $caseOpened,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['telegram'];
    }

    public function toTelegram(object $notifiable): TelegramMessage
    {
        $reviewList = $this->recipient->reviewList;

        $message = TelegramMessage::create()
            ->line('📋 *Una familia confirmó una coincidencia*')
            ->line("Lista: {$reviewList->reference()} — {$reviewList->title}")
            ->line("Par: {$this->entry->reference()} ({$this->entry->kindLabel()})")
            ->line("Responde: {$this->recipient->displayName()} ({$this->recipient->sideLabel()})");

        if ($this->caseOpened) {
            $message->line('✅ Las dos familias confirmaron: se abrió el caso de coincidencia.');
        }

        return $message->button('Ver la lista', route('admin.review-lists.show', $reviewList));
    }
}
