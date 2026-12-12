<?php

namespace App\Notifications;

use App\Models\PetCredential;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use NotificationChannels\Telegram\TelegramMessage;

/**
 * Staff-facing Telegram ping when an IDM is issued, renewed or reissued.
 */
class NewCredentialIssued extends Notification
{
    use Queueable;

    public function __construct(
        public PetCredential $credential,
        public string $action = 'emitido',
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
        $expiry = $this->credential->expires_at?->format('d/m/Y') ?? 'sin vencimiento';

        return TelegramMessage::create()
            ->line("🪪 IDM {$this->action}")
            ->line("Referencia: {$this->credential->reference()}")
            ->line("Mascota: {$this->credential->pet_name}")
            ->line("Plan: {$this->credential->plan->label()}")
            ->line("Vigencia: {$expiry}")
            ->button('Ver ficha', $this->credential->publicUrl());
    }
}
