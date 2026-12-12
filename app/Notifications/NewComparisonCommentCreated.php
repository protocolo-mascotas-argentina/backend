<?php

namespace App\Notifications;

use App\Models\PetComparison;
use BeyondCode\Comments\Comment;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use NotificationChannels\Telegram\TelegramMessage;

class NewComparisonCommentCreated extends Notification
{
    use Queueable;

    public function __construct(
        public Comment $comment,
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

    public function toTelegram(object $notifiable): TelegramMessage
    {
        $commenterName = $this->comment->commentator->name ?? 'Desconocido';
        $lost = $this->petComparison->lostPet->pet_name ?? 'perdido';
        $found = $this->petComparison->foundPet->pet_name ?? 'encontrado';

        return TelegramMessage::create()
            ->line('💬 *Nuevo comentario en una comparativa*')
            ->line("👤 *De:* {$commenterName}")
            ->line("🔍 *Comparativa:* {$this->petComparison->reference()} ({$lost} vs {$found})")
            ->line('💭 *Comentario:*')
            ->line($this->comment->comment)
            ->line($this->petComparison->url);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [];
    }
}
