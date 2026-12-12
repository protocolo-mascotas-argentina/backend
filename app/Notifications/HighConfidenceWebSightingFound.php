<?php

namespace App\Notifications;

use App\Models\WebSighting;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use NotificationChannels\Telegram\TelegramMessage;

class HighConfidenceWebSightingFound extends Notification
{
    use Queueable;

    public function __construct(public WebSighting $webSighting) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['telegram'];
    }

    public function toTelegram(object $notifiable): TelegramMessage
    {
        $sighting = $this->webSighting;
        $pet = $sighting->pet;
        $matched = implode(', ', $sighting->matched ?? []);

        $message = TelegramMessage::create()
            ->line('🔎 *Posible coincidencia web encontrada*')
            ->line('Mascota: '.($pet ? 'MMN'.$pet->id.' '.($pet->name ?: '') : 'N/D'))
            ->line("Confianza: {$sighting->confidence}%");

        if ($matched !== '') {
            $message->line("Coincide en: {$matched}");
        }

        if ($sighting->title) {
            $message->line($sighting->title);
        }

        return $message
            ->line('Aviso: '.$sighting->url)
            ->line('Revisar: '.route('admin.web-sightings.index'));
    }
}
