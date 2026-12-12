<?php

namespace App\Notifications;

use App\Models\LostPet;
use App\Models\QuickSightseeing;
use App\Utils\Telegram\TelegramMarkdown;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use NotificationChannels\Telegram\TelegramMessage;

class SightingReunionPendingTelegram extends Notification
{
    use Queueable;

    public function __construct(public LostPet $lostPet, public QuickSightseeing $quickSightseeing) {}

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
            ->line('🏠 *¿Reencuentro gracias a un avistaje?*')
            ->line(TelegramMarkdown::escape(($this->lostPet->pet_name ?: 'Una mascota').' (MMN'.$this->lostPet->petable_id.')').' volvió a casa y quien reportó un avistaje había dicho "¡es este!".')
            ->line('Si fue gracias al avistaje, confirmalo para darle el reconocimiento.')
            ->button('Revisar', route('admin.quick-sightings.show', $this->quickSightseeing->form_submission_id));
    }
}
