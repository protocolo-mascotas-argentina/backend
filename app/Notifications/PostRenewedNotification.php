<?php

namespace App\Notifications;

use App\Models\FoundPet;
use App\Models\LostPet;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use NotificationChannels\Telegram\TelegramMessage;

class PostRenewedNotification extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(public array $posts)
    {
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
        $count = count($this->posts);
        $renewedAt = now()->format('d/m/Y H:i');

        $message = TelegramMessage::create()
            ->line('🔄 *Publicaciones Renovadas*')
            ->line("📦 *Total:* {$count}");

        foreach ($this->posts as $post) {
            $postLabel = match (get_class($post)) {
                LostPet::class => '🔴 Perdida',
                FoundPet::class => '🟢 Encontrada',
                default => '📌 Publicación',
            };

            $postName = $post->pet_name ?: 'sin nombre';
            $mmn = $post->petable?->id;
            $reference = $mmn ? "MMN {$mmn}" : "ID {$post->id}";

            $message->line("- {$postLabel}: {$postName} ({$reference})");
        }

        $message->line("🕒 *Fecha:* {$renewedAt} hs");

        return $message;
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
