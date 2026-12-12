<?php

namespace App\Notifications;

use App\Models\PetSightseeing;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use NotificationChannels\Telegram\TelegramMessage;

class PotentialSightingFound extends Notification
{
    use Queueable;

    public function __construct(public PetSightseeing $petSightseeing) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['telegram'];
    }

    public function toTelegram(object $notifiable): TelegramMessage
    {
        $sighting = $this->petSightseeing;
        $lostPet = $sighting->lostPet;

        $message = TelegramMessage::create()
            ->line('👀 *Posible avistaje urgente*')
            ->line("Perdido: {$sighting->lost_pet_id} · Avistado: {$sighting->seen_pet_id}")
            ->line("Coincidencia: {$sighting->match}% · Distancia: {$sighting->distance} km");

        if ($sighting->isPhotoEscalated() && $sighting->photo_score !== null) {
            $message->line('📸 Escalado por fotos: '.round($sighting->photo_score * 100).'%');
        }

        if ($lostPet !== null && $lostPet->user_id === null) {
            $message->line('⚠️ Dueño sin cuenta: solo puede enterarse por mail o teléfono');
        }

        return $message->button('Ver', route('pet.sightseeings.show', $sighting->id));
    }
}
