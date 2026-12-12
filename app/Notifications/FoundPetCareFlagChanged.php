<?php

namespace App\Notifications;

use App\Models\FoundPet;
use App\Models\Pet;
use App\Utils\Enums\FoundPetCareFlag;
use App\Utils\Telegram\TelegramMarkdown;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;
use NotificationChannels\Telegram\TelegramMessage;

/**
 * Internal alert for the moderation chat: a pet in tránsito was flagged as up
 * for adoption or in need of a new foster home.
 */
class FoundPetCareFlagChanged extends Notification
{
    use Queueable;

    /**
     * How much of the holder's note we quote before linking to the post.
     */
    private const REASON_LIMIT = 300;

    public function __construct(
        public Pet $pet,
        public FoundPet $post,
        public FoundPetCareFlag $flag,
        public bool $raised,
        public ?string $reason = null,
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
        $headline = $this->raised
            ? $this->flag->emoji().' *'.$this->flag->label().'*'
            : '↩️ *Se dio de baja: '.$this->flag->label().'*';

        $message = TelegramMessage::create()
            ->line($headline)
            ->line('🐾 *Mascota:* '.TelegramMarkdown::escape($this->petLabel()))
            ->line('📋 *Aviso:* Mascota encontrada · '.$this->pet->reference());

        $area = $this->post->location->friendly_area ?? null;

        if ($area) {
            $message->line('📍 *Zona:* '.TelegramMarkdown::escape($area));
        }

        $reason = trim((string) $this->reason);

        if ($this->raised && $reason !== '') {
            $message->line('💭 *Motivo:*')
                ->line(TelegramMarkdown::escape(Str::limit($reason, self::REASON_LIMIT)));
        }

        $message->button('Ver aviso', route('pet.profile', $this->pet));

        return $message;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'found_pet_id' => $this->post->id,
            'flag' => $this->flag->value,
            'raised' => $this->raised,
        ];
    }

    private function petLabel(): string
    {
        $name = trim((string) $this->post->pet_name);

        return $name !== '' ? $name : 'sin nombre';
    }
}
