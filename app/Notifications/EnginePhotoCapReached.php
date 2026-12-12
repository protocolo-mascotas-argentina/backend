<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use NotificationChannels\Telegram\TelegramMessage;

class EnginePhotoCapReached extends Notification
{
    use Queueable;

    public function __construct(
        public string $kind,
        public int $cap,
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
        $label = $this->kind === 'sighting' ? 'avistajes' : 'comparaciones';

        return TelegramMessage::create()
            ->line('📸 *Tope diario de fotos alcanzado*')
            ->line("Motor de {$label}: {$this->cap} corridas hoy.")
            ->line('Hasta mañana las coincidencias se evalúan solo por datos.')
            ->button('Ajustar topes', route('admin.matching.index'));
    }
}
