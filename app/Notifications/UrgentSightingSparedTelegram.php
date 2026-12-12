<?php

namespace App\Notifications;

use App\Models\CaseReviewSpare;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use NotificationChannels\Telegram\TelegramMessage;

/**
 * A family set aside a fresh sighting from their case review: sightings are
 * time critical, so the team hears about it right away.
 */
class UrgentSightingSparedTelegram extends Notification
{
    use Queueable;

    public function __construct(public CaseReviewSpare $spare) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['telegram'];
    }

    public function toTelegram(object $notifiable): TelegramMessage
    {
        $lostPet = $this->spare->lostPet;
        $sighting = $this->spare->counterpart()?->petable;

        return TelegramMessage::create()
            ->line('🚨 *Una familia reservó un avistaje reciente*')
            ->line('Caso: '.($lostPet->petable?->reference() ?? "perdido #{$lostPet->id}").' — '.($lostPet->petable?->name ?: $lostPet->pet_name ?: 'sin nombre'))
            ->line('Avistaje: '.($sighting?->reference() ?? "#{$this->spare->counterpart_id}").', reservado en el repaso caso por caso.')
            ->button('Ver reservados', route('admin.case-review-spares.index'));
    }
}
