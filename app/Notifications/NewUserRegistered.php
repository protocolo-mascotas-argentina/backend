<?php

namespace App\Notifications;

use App\Models\User;
use App\Utils\Telegram\TelegramMarkdown;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use NotificationChannels\Telegram\TelegramMessage;

class NewUserRegistered extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(public User $user)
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
        $registeredAt = $this->user->created_at?->format('d/m/Y H:i') ?? 'N/A';

        return TelegramMessage::create()
            ->line('🎉 *Nuevo Usuario Registrado*')
            ->line('👤 *Nombre:* '.TelegramMarkdown::escape($this->user->name))
            ->line('✉️ *Email:* '.TelegramMarkdown::escape($this->user->email))
            ->line("🕒 *Fecha:* {$registeredAt} hs")
            ->button('Ver actividad', route('admin.users.activity', $this->user));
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
