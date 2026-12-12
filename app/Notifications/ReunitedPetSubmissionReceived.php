<?php

namespace App\Notifications;

use App\Models\FormSubmission;
use App\Models\Pet;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use NotificationChannels\Telegram\TelegramMessage;

/**
 * Internal, staff-facing Telegram alert sent to the admin chat as soon as a
 * reunion form arrives. States whether it was applied on the spot or is waiting
 * in the approval queue, so moderators know if action is required.
 */
class ReunitedPetSubmissionReceived extends Notification
{
    use Queueable;

    public function __construct(
        public FormSubmission $submission,
        public Pet $pet,
        public bool $pendingApproval,
    ) {}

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
        $name = $this->pet->name ?: 'Mascota';

        $message = TelegramMessage::create()
            ->line($this->pendingApproval
                ? '⏳ *Reencuentro pendiente de aprobación*'
                : '✅ *Reencuentro declarado y aplicado*')
            ->line("🐾 *Mascota:* {$name} (MMN{$this->pet->id})")
            ->line("👤 *Reportado por:* {$this->reporter()}")
            ->line("🎫 *Token:* {$this->submission->event_id}");

        $createdAt = $this->submission->created_at?->format('d/m/Y H:i');
        if ($createdAt) {
            $message->line("🕒 *Fecha:* {$createdAt} hs");
        }

        $story = trim((string) $this->submission->fromPayload('story'));
        if ($story !== '') {
            $message->line("📝 {$story}");
        }

        if ($this->pendingApproval) {
            $message->line('Requiere verificación y aprobación de un moderador.');
            $message->button('Revisar reencuentros', url(route('admin.reunited.index')));

            return $message;
        }

        $message->button('Ver ficha', url(route('pet.profile', $this->pet)));

        return $message;
    }

    private function reporter(): string
    {
        $user = $this->submission->user;

        if ($user !== null) {
            return trim(($user->name ?: '').' ('.$user->email.')');
        }

        $contactName = trim((string) $this->submission->fromPayload('contact_name')) ?: 'Invitado';
        $contact = trim((string) ($this->submission->fromPayload('contact_email')
            ?: $this->submission->fromPayload('contact_phone')));

        return $contact !== '' ? "{$contactName} ({$contact})" : $contactName;
    }
}
