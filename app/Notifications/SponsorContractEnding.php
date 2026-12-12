<?php

namespace App\Notifications;

use App\Models\SponsorContract;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use NotificationChannels\Telegram\TelegramMessage;

/**
 * Tells the team a sponsorship is about to end, while there is still time to
 * talk about renewing it.
 */
class SponsorContractEnding extends Notification
{
    use Queueable;

    public function __construct(
        public SponsorContract $contract,
        public int $daysLeft,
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
        return TelegramMessage::create()
            ->line('📅 Patrocinio por vencer')
            ->line("Patrocinador: {$this->contract->sponsor->name}")
            ->line("Contrato: {$this->contract->reference}")
            ->line("Finaliza: {$this->contract->ends_at->format('d/m/Y')} (en {$this->daysLeft} días)")
            ->line(route('admin.sponsors.show', $this->contract->sponsor));
    }
}
