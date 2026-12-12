<?php

namespace App\Notifications;

use App\Models\Message;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use NotificationChannels\Telegram\TelegramMessage;

class NewMessageLeft extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(public Message $message)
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
        $mmn = $this->message->messageable?->petable?->id;
        $createdAt = $this->message->created_at?->format('d/m/Y H:i') ?? 'N/A';
        $isTeamThread = $this->message->conversation?->isStaffThread() ?? false;

        $message = TelegramMessage::create()
            ->line($isTeamThread ? '📨 *Nuevo mensaje al equipo*' : '📨 *Nuevo Mensaje*')
            ->lineIf((bool) $mmn, "🐾 *MMN:* {$mmn}")
            ->line("👤 *Nombre:* {$this->message->authorNameFor()}")
            ->lineIf(filled($this->message->mobile), "📱 *Móvil:* {$this->message->mobile}")
            ->lineIf(filled($this->message->email), "✉️ *Email:* {$this->message->email}")
            ->line('💭 *Mensaje:*')
            ->line($this->message->body)
            ->line("🕒 *Fecha:* {$createdAt} hs");

        if ($mmn) {
            $message->button('Ver mascota', route('admin.pets.edit', $mmn));
        } elseif ($this->message->conversation_id !== null) {
            $message->button('Ver conversación', route('admin.messages.show', $this->message->conversation_id));
        } else {
            $message->button('Ver mensajes', route('admin.messages.index'));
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
