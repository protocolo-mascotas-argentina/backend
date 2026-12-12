<?php

namespace App\Notifications;

use App\Ads\Models\Ad;
use App\Utils\Telegram\TelegramMarkdown;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use NotificationChannels\Telegram\TelegramMessage;

class NewAdCreated extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(public Ad $ad)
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
        $sponsor = $this->ad->sponsor?->name ?? 'Desconocido';
        $createdAt = $this->ad->created_at?->format('d/m/Y H:i') ?? 'N/A';

        $message = TelegramMessage::create()
            ->line('📢 *Nueva Publicidad*')
            ->line("🆔 *ID:* {$this->ad->id}")
            ->line('📝 *Título:* '.TelegramMarkdown::escape($this->ad->title))
            ->line('🏷️ *Categoría:* '.TelegramMarkdown::escape($this->ad->category))
            ->line('👤 *Anunciante:* '.TelegramMarkdown::escape($sponsor))
            ->line("📊 *Estado:* {$this->ad->status}")
            ->line("🕒 *Fecha:* {$createdAt} hs");

        if ($this->ad->target_url) {
            $message->button('Ver destino', $this->ad->target_url);
        }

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
