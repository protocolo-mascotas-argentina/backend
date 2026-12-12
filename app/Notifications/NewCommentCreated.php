<?php

namespace App\Notifications;

use App\Models\Pet;
use App\Utils\Telegram\TelegramMarkdown;
use BeyondCode\Comments\Comment;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use NotificationChannels\Telegram\TelegramMessage;

class NewCommentCreated extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(
        public Comment $comment,
        public Pet $pet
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
        $post = $this->pet->getPostModel();
        $recipient = $post?->user?->name ?? 'Desconocido';
        $commenterName = $this->comment->commentator?->name ?? 'Desconocido';

        return TelegramMessage::create()
            ->line('💬 *Nuevo Comentario en Aviso*')
            ->line('👤 *De:* '.TelegramMarkdown::escape($commenterName))
            ->line("📋 *Pet ID:* {$this->pet->id}")
            ->line('🎯 *Destinatario:* '.TelegramMarkdown::escape($recipient))
            ->line('💭 *Comentario:*')
            ->line(TelegramMarkdown::escape($this->comment->comment));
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
