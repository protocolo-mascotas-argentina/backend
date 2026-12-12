<?php

namespace App\Notifications;

use App\Models\PetSightseeing;
use App\Models\SighterVerdict;
use App\Utils\Telegram\TelegramMarkdown;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use NotificationChannels\Telegram\TelegramMessage;

class SighterSaysThisIsItTelegram extends Notification
{
    use Queueable;

    public function __construct(public SighterVerdict $verdict, public PetSightseeing $sighting) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['telegram'];
    }

    public function toTelegram(object $notifiable): TelegramMessage
    {
        $lostPet = $this->sighting->lostPet;

        $message = TelegramMessage::create()
            ->line($this->verdict->isUrgent() || $this->verdict->quickSightseeing?->is_injured ? '🚨 *¡Es este! (urgente)*' : '👀 *¡Es este!*')
            ->line('Quien reportó un avistaje dice que es '.TelegramMarkdown::escape(($lostPet->pet_name ?? 'la mascota').' (MMN'.$lostPet?->petable_id.')').'.')
            ->line('Similitud: '.$this->sighting->match.'% · '.$this->sighting->distance.' km');

        if ($this->verdict->quickSightseeing?->is_injured) {
            $message->line('🩹 Está herida');
        }

        if ($this->verdict->still_there !== null) {
            $message->line('Estado: '.$this->verdict->still_there->label().($this->verdict->can_hold ? ' · puede retenerla' : ''));
        }

        return $message
            ->line($this->verdict->shares_contact ? 'Compartió su contacto con la familia.' : 'No compartió su contacto.')
            ->button('Ver el avistaje', route('pet.sightseeings.show', $this->sighting));
    }
}
