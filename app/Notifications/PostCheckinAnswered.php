<?php

namespace App\Notifications;

use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\PostCheckin;
use App\Models\SeenPet;
use App\Utils\Enums\PostCheckinAnswer;
use App\Utils\Enums\PostStatus;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;
use NotificationChannels\Telegram\TelegramMessage;

/**
 * Internal alert for the moderation chat: what came back from a check-in and
 * whether it moved the post. Goes to the team's own chat, never to a channel.
 */
class PostCheckinAnswered extends Notification
{
    use Queueable;

    /**
     * How much of the free-text note we quote before linking to the board.
     */
    private const NOTE_LIMIT = 300;

    public function __construct(
        public PostCheckin $checkin,
        public PostCheckinAnswer $answer,
        public ?PostStatus $appliedStatus = null,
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
        $post = $this->checkin->post;
        $pet = $this->checkin->pet;

        $message = TelegramMessage::create()
            ->line('📮 *Respuesta de chequeo de estado*')
            ->line('🐾 *Mascota:* '.$this->petLabel($post))
            ->line('📋 *Aviso:* '.$this->checkin->postTypeLabel().($pet !== null ? ' · '.$pet->reference() : ''))
            ->line('✅ *Respuesta:* '.$this->answer->label())
            ->line('📬 *Contacto:* '.$this->checkin->email);

        if ($this->appliedStatus !== null) {
            $message->line('🔄 *Aviso pasó a:* '.$this->appliedStatus->label());
        }

        if ($this->answer === PostCheckinAnswer::Reunited) {
            $message->line('📝 Esperamos que complete el formulario de reencuentro.');
        }

        $note = trim((string) $this->checkin->note);

        if ($note !== '') {
            $message->line('💭 *Nota:*')
                ->line(Str::limit($note, self::NOTE_LIMIT));
        }

        $message->button('Ver chequeos', route('admin.checkins.index'));

        if ($post !== null && $pet !== null) {
            $message->button('Ver aviso', route('pet.profile', $pet));
        }

        return $message;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'checkin_id' => $this->checkin->id,
            'answer' => $this->answer->value,
        ];
    }

    private function petLabel(LostPet|FoundPet|SeenPet|null $post): string
    {
        $name = trim((string) ($post->pet_name ?? ''));

        return $name !== '' ? $name : 'sin nombre';
    }
}
