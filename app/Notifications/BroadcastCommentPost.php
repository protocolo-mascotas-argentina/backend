<?php

namespace App\Notifications;

use App\Models\Pet;
use BeyondCode\Comments\Comment;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use NotificationChannels\Telegram\TelegramMessage;

/**
 * Public announcement of a new comment on a pet post for the community Telegram
 * channel. Exposes only the commenter's public display name, the pet descriptor
 * and the comment text, never owner contact details or exact address.
 */
class BroadcastCommentPost extends Notification
{
    use Queueable;

    public function __construct(
        public Comment $comment,
        public Pet $pet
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
        $commenterName = $this->comment->commentator?->name ?? 'Alguien';
        $topicId = config('services.telegram-bot-api.channel_topic_id');

        $message = TelegramMessage::create()
            ->content($this->buildCaption($commenterName))
            ->button('Ver aviso', route('pet.profile', $this->pet));

        if ($topicId) {
            $message->options(['message_thread_id' => (int) $topicId]);
        }

        return $message;
    }

    private function buildCaption(string $commenterName): string
    {
        $lines = ['💬 *Nuevo comentario en un aviso*'];

        $emoji = $this->pet->getPetEmoji() ?? '🐾';
        $descriptor = trim(($this->pet->name ? $this->pet->name.' — ' : '').($this->pet->breed ?? 'Sin raza definida'));
        $lines[] = "{$emoji} {$descriptor}";

        $lines[] = "👤 {$commenterName} escribió:";
        $lines[] = '';
        $lines[] = $this->comment->comment;

        return implode("\n", $lines);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [];
    }
}
