<?php

namespace App\Notifications;

use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\ReunitedPet;
use App\Models\SeenPet;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;
use NotificationChannels\Telegram\TelegramFile;
use NotificationChannels\Telegram\TelegramMessage;

/**
 * Public, PII-free celebration of a reunion for the community Telegram topic
 * group. Shares only the happy outcome (species, name, general area, date).
 * Never exposes owner, contact details, exact address, story or links.
 */
class BroadcastReunion extends Notification
{
    use Queueable;

    /**
     * @param  array<int, LostPet|FoundPet|SeenPet>  $posts
     */
    public function __construct(
        public ReunitedPet $reunitedPet,
        public ?Pet $pet = null,
        public array $posts = [],
    ) {}

    public function via(object $notifiable): array
    {
        return ['telegram'];
    }

    public function toTelegram(object $notifiable): TelegramFile|TelegramMessage
    {
        $caption = $this->buildCaption();
        $photoUrl = $this->firstPost()?->getPictureURL();
        $topicId = config('services.telegram-bot-api.channel_topic_id');

        if ($photoUrl && ! Str::startsWith($photoUrl, 'data:')) {
            $message = TelegramFile::create()
                ->content($caption)
                ->photo($photoUrl);
        } else {
            $message = TelegramMessage::create()->content($caption);
        }

        if ($this->pet instanceof Pet) {
            $message->button('Ver historia', route('pet.profile', $this->pet));
        }

        if ($topicId) {
            $message->options(['message_thread_id' => (int) $topicId]);
        }

        return $message;
    }

    private function buildCaption(): string
    {
        $emoji = $this->pet?->getPetEmoji() ?? '🐾';
        $name = $this->reunitedPet->pet_name ?: 'Una mascota';

        $lines = [
            '🎉🏠 ¡Reencuentro!',
            "{$emoji} *{$name}* volvió con su familia.",
        ];

        $area = $this->reunionArea();
        if ($area) {
            $lines[] = "📍 {$area}";
        }

        $reunitedAt = $this->reunitedPet->reunited_at?->format('d/m/Y');
        if ($reunitedAt) {
            $lines[] = "📅 {$reunitedAt}";
        }

        $lines[] = '';
        $lines[] = 'Gracias a toda la comunidad por ayudar a que vuelva a casa 🙏❤️';

        return implode("\n", $lines);
    }

    private function reunionArea(): ?string
    {
        foreach ($this->posts as $post) {
            $area = $post->location?->friendlyArea;
            if ($area) {
                return $area;
            }
        }

        return null;
    }

    private function firstPost(): LostPet|FoundPet|SeenPet|null
    {
        return $this->posts[0] ?? null;
    }
}
