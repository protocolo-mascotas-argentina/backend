<?php

namespace App\Notifications;

use App\Models\QuickSightseeing;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use NotificationChannels\Telegram\TelegramMessage;

class QuickSightingDelayedTelegram extends Notification
{
    use Queueable;

    public function __construct(public QuickSightseeing $quickSightseeing, public int $minutes) {}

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
            ->line('⏳ *Avistaje rápido demorado*')
            ->line('El avistaje #'.$this->quickSightseeing->id.' lleva más de '.$this->minutes.' minutos sin procesarse y quien lo reportó está mirando el seguimiento.')
            ->button('Revisar', route('admin.quick-sightings.show', $this->quickSightseeing->form_submission_id));
    }
}
