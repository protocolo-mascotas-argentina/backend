<?php

namespace App\Notifications;

use App\Models\PetComparison;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use NotificationChannels\Telegram\TelegramMessage;

class PotentialMatchFound extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(
        public PetComparison $petComparison
    ) {
        //
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['telegram'];
    }

    public function toTelegram(object $notifiable)
    {
        $url = url(route('pet.matches.show', $this->petComparison->id));

        return TelegramMessage::create()
            // Optional recipient user id.
           //  ->to($notifiable->telegram_user_id)
            // Markdown supported.
            ->line('Posible Compatibilidad')
            ->line("Perdido: {$this->petComparison->lostPet->id}")
            ->line("Encontrado: {$this->petComparison->foundPet->id}")
            ->when(
                $this->petComparison->isPhotoEscalated() && $this->petComparison->photo_score !== null,
                fn (TelegramMessage $message) => $message->line('📸 Escalado por fotos: '.round($this->petComparison->photo_score * 100).'%')
            )
            ->button('Ver', $url);
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->line('The introduction to the notification.')
            ->action('Notification Action', url('/'))
            ->line('Thank you for using our application!');
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            //
        ];
    }
}
