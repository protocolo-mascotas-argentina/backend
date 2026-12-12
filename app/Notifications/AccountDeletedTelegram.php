<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use NotificationChannels\Telegram\TelegramMessage;

class AccountDeletedTelegram extends Notification
{
    use Queueable;

    /**
     * @param  array{user_id:int,deleted_email:string,deleted_name:string,reason:string,outcome:string,contacts_anonymized:int,lost_pets_detached:int,found_pets_detached:int,seen_pets_detached:int}  $summary
     */
    public function __construct(public array $summary) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['telegram'];
    }

    public function toTelegram(object $notifiable): TelegramMessage
    {
        $s = $this->summary;

        return TelegramMessage::create()
            ->line('🗑️ *Cuenta de usuario eliminada*')
            ->line("Usuario ID: {$s['user_id']}")
            ->line("Nombre: {$s['deleted_name']}")
            ->line("Email: {$s['deleted_email']}")
            ->line("Resultado: {$s['outcome']}")
            ->line("Posts desvinculados: perdidos {$s['lost_pets_detached']}, encontrados {$s['found_pets_detached']}, avistados {$s['seen_pets_detached']}")
            ->line("Contactos anonimizados: {$s['contacts_anonymized']}")
            ->line('Motivo:')
            ->line($s['reason']);
    }
}
