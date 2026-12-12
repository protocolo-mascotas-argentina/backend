<?php

namespace App\Notifications;

use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\SeenPet;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;
use NotificationChannels\Telegram\TelegramFile;
use NotificationChannels\Telegram\TelegramMessage;

/**
 * Public celebration of an "apoyo solidario" for a pet post on the community
 * Telegram channel. Shows the supporter's first name (already public on the
 * post) and their optional message; never any private contact data.
 */
class BroadcastPetSupport extends Notification
{
    use Queueable;

    public function __construct(
        public LostPet|FoundPet|SeenPet $post,
        public User $supporter,
        public int $supportsCount,
        public ?string $message = null,
    ) {}

    public function via(object $notifiable): array
    {
        return ['telegram'];
    }

    public function toTelegram(object $notifiable): TelegramFile|TelegramMessage
    {
        $caption = $this->buildCaption();
        $photoUrl = $this->post->getPictureURL();
        $topicId = config('services.telegram-bot-api.channel_topic_id');

        if ($photoUrl && ! Str::startsWith($photoUrl, 'data:')) {
            $message = TelegramFile::create()
                ->content($caption)
                ->photo($photoUrl);
        } else {
            $message = TelegramMessage::create()->content($caption);
        }

        $pet = $this->post->petable;
        if ($pet instanceof Pet) {
            $message->button('Sumate a ayudar', route('pet.profile', $pet));
        }

        if ($topicId) {
            $message->options(['message_thread_id' => (int) $topicId]);
        }

        return $message;
    }

    private function buildCaption(): string
    {
        $pet = $this->post->petable;
        $petLabel = $pet instanceof Pet
            ? trim(($pet->getPetEmoji() ?? '🐾').' '.($pet->name ?: 'una mascota'))
            : 'una mascota';

        $supporterName = Str::of($this->supporter->name ?? 'Alguien')->trim()->explode(' ')->first();

        $lines = [
            '❤️ ¡Nuevo apoyo solidario!',
            "{$supporterName} apoyó a {$petLabel}",
        ];

        if ($this->message) {
            $lines[] = '';
            $lines[] = '💬 “'.Str::limit(trim($this->message), 200).'”';
        }

        $lines[] = '';
        $lines[] = $this->supportsCount === 1
            ? '🙌 Es el primer apoyo. ¡Sumate!'
            : "🙌 Ya son {$this->supportsCount} personas ayudando";

        return implode("\n", $lines);
    }
}
