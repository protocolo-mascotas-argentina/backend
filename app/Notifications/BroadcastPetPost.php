<?php

namespace App\Notifications;

use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\SeenPet;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;
use NotificationChannels\Telegram\TelegramFile;
use NotificationChannels\Telegram\TelegramMessage;

/**
 * Public, PII-free announcement of a lost/found/seen pet post for the community
 * Telegram channel. Never exposes contact details, exact address or rewards.
 */
class BroadcastPetPost extends Notification
{
    use Queueable;

    public function __construct(public LostPet|FoundPet|SeenPet $post) {}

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
            $message->button('Ver ficha completa', route('pet.profile', $pet));
        }

        if ($topicId) {
            $message->options(['message_thread_id' => (int) $topicId]);
        }

        return $message;
    }

    private function buildCaption(): string
    {
        $pet = $this->post->petable;

        $lines = [$this->headerFor()];

        if ($pet instanceof Pet) {
            $emoji = $pet->getPetEmoji() ?? '🐾';
            $descriptor = trim(($pet->name ? $pet->name.' — ' : '').($pet->breed ?? 'Sin raza definida'));
            $lines[] = "{$emoji} {$descriptor}";

            $gender = trim($pet->getGenderEmoji().' '.$pet->getGenderText());
            if ($gender !== '') {
                $lines[] = $gender;
            }
        }

        $area = $this->post->location?->friendlyArea;
        if ($area) {
            $lines[] = "📍 {$area}";
        }

        $lines[] = '';
        $lines[] = $this->callToActionFor();

        return implode("\n", $lines);
    }

    private function headerFor(): string
    {
        return match (true) {
            $this->post instanceof LostPet => '🔴 Mascota perdida',
            $this->post instanceof FoundPet => '🟢 Mascota encontrada',
            $this->post instanceof SeenPet => '👀 Mascota avistada',
        };
    }

    private function callToActionFor(): string
    {
        return match (true) {
            $this->post instanceof LostPet => '¿La viste? Ayudanos a encontrarla 🙏',
            $this->post instanceof FoundPet => '¿La reconocés? Ayudanos a reunirla con su familia 🙏',
            $this->post instanceof SeenPet => '¿Sabés de quién es? Compartí para ayudar 🙏',
        };
    }
}
