<?php

namespace App\Notifications;

use App\Models\OutreachPlan;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use NotificationChannels\Telegram\TelegramMessage;

/**
 * Asks a moderator to finish an outreach plan the activation could not send on
 * its own: too few groups in the directory for the area, or no email to mail it
 * to.
 */
class OutreachPlanNeedsReview extends Notification
{
    use Queueable;

    public function __construct(
        public OutreachPlan $plan,
        public string $reason,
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
            ->line('📣 Lista de difusión para revisar')
            ->line("Aviso: MMN {$this->plan->pet_id}")
            ->line("Motivo: {$this->reason}")
            ->line("Grupos en la lista: {$this->plan->targets()->count()}")
            ->line(route('pet.outreach.show', $this->plan->pet_id));
    }
}
