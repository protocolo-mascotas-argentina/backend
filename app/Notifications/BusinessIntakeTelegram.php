<?php

namespace App\Notifications;

use App\Models\UserIntake;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use NotificationChannels\Telegram\TelegramMessage;

/**
 * A veterinaria, pet shop, refugio or ONG said who they are on "contanos sobre
 * vos": the team hears about it while the lead is warm.
 */
class BusinessIntakeTelegram extends Notification
{
    use Queueable;

    public function __construct(private UserIntake $intake) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['telegram'];
    }

    public function toTelegram(object $notifiable): TelegramMessage
    {
        $intake = $this->intake;

        return TelegramMessage::create()
            ->line('🏪 *Nuevo contacto: '.$intake->identity->label().'*')
            ->line('Nombre: '.($intake->business_name ?: '—'))
            ->line('Localidad: '.($intake->business_locality ?: '—'))
            ->line('Contacto: '.($intake->business_contact ?: '—'))
            ->line('Cuenta: '.$intake->user->email)
            ->line('Motivos: '.$intake->intentCases()->map->label()->implode(' · '))
            ->line('Ver en el panel: /admin/sistema/intake');
    }
}
