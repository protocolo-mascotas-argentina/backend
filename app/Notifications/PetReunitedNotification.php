<?php

namespace App\Notifications;

use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\ReunitedPet;
use App\Models\SeenPet;
use App\Models\User;
use App\Utils\Telegram\TelegramMarkdown;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use NotificationChannels\Telegram\TelegramMessage;

/**
 * Internal, staff-facing Telegram alert sent to the admin chat when a reunion
 * is declared. Includes full operational detail (owner, posts involved, story)
 * so the team can verify and celebrate. Not for public channels.
 */
class PetReunitedNotification extends Notification
{
    use Queueable;

    /**
     * @param  array<int, LostPet|FoundPet|SeenPet>  $posts
     */
    public function __construct(
        public ReunitedPet $reunitedPet,
        public ?Pet $pet = null,
        public ?User $user = null,
        public array $posts = [],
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
        $name = $this->reunitedPet->pet_name ?: 'Mascota';

        $message = TelegramMessage::create()
            ->line('🎉 *¡Reencuentro!*')
            ->line('🐾 '.TelegramMarkdown::bold($name).' volvió con su familia.');

        if ($this->user !== null) {
            $owner = trim(($this->user->name ?: '').' ('.$this->user->email.')');
            $message->line('👤 *Declarado por:* '.TelegramMarkdown::escape($owner));
        }

        $reunitedAt = $this->reunitedPet->reunited_at?->format('d/m/Y');
        if ($reunitedAt) {
            $message->line("📅 *Fecha:* {$reunitedAt}");
        }

        foreach ($this->posts as $post) {
            $message->line($this->postLine($post));
        }

        $story = trim((string) $this->reunitedPet->story);
        if ($story !== '') {
            $message->line('📝 '.TelegramMarkdown::escape($story));
        }

        if ($this->pet !== null) {
            $message->button('Ver ficha', url(route('pet.profile', $this->pet)));
        }

        return $message;
    }

    private function postLine(LostPet|FoundPet|SeenPet $post): string
    {
        $label = match (get_class($post)) {
            LostPet::class => '🔴 Perdida',
            FoundPet::class => '🟢 Encontrada',
            SeenPet::class => '👀 Avistada',
            default => '📌 Publicación',
        };

        $mmn = $post->petable?->id;
        $reference = $mmn ? "MMN {$mmn}" : "ID {$post->id}";

        return "- {$label}: {$reference}";
    }
}
