<?php

namespace App\Notifications;

use App\Models\PosterImage;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use NotificationChannels\Telegram\TelegramMessage;

class NewPosterGenerated extends Notification
{
    use Queueable;

    public function __construct(public PosterImage $posterImage) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['telegram'];
    }

    public function toTelegram(object $notifiable): TelegramMessage
    {
        $poster = $this->posterImage;
        $payload = $poster->payload ?? [];

        $author = $poster->user
            ? ($poster->user->name ?: $poster->user->email)
            : 'Invitado';
        $petName = trim((string) ($payload['name'] ?? '')) ?: 'Sin nombre';
        $location = collect([$payload['zone'] ?? null, $payload['province'] ?? null])
            ->filter()
            ->implode(', ');

        $message = TelegramMessage::create()
            ->line('🖼️ Nuevo cartel generado')
            ->line("Cartel: #{$poster->id}")
            ->line("Tipo: {$poster->template->label()}")
            ->line("Mascota: {$petName}")
            ->line('Autor: '.$author);

        if ($location !== '') {
            $message->line("Zona: {$location}");
        }

        return $message;
    }
}
