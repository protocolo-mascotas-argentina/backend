<?php

namespace App\Notifications;

use App\Models\Pet;
use App\Models\User;
use App\Services\Media\MediaClassification;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use NotificationChannels\Telegram\TelegramMessage;

/**
 * Announces on the staff channel that an operator changed what an image shows or
 * who may see it. Moderation of family photos happens one image at a time and is
 * easy to do quietly, so the team sees every call as it is made.
 */
class PetMediaReclassified extends Notification
{
    use Queueable;

    public function __construct(
        public Pet $pet,
        public int $mediaId,
        public MediaClassification $before,
        public MediaClassification $after,
        public User $actor,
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
        $actor = $this->actor->name ?: $this->actor->email;

        return TelegramMessage::create()
            ->line('🔒 Foto reclasificada')
            ->line("Mascota: {$this->pet->name} ({$this->pet->reference()})")
            ->line("Imagen: #{$this->mediaId}")
            ->line("Categoría: {$this->before->category->shortLabel()} → {$this->after->category->shortLabel()}")
            ->line("Visibilidad: {$this->before->visibility->label()} → {$this->after->visibility->label()}")
            ->line("Operador: {$actor}")
            ->button('Ver publicación', route('pet.profile', $this->pet));
    }
}
