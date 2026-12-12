<?php

namespace App\Notifications;

use App\Models\FormSubmission;
use App\Utils\Telegram\TelegramMarkdown;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use NotificationChannels\Telegram\TelegramMessage;

class NewFormSubmission extends Notification
{
    use Queueable;

    private const QUICK_SIGHTING_TYPE = 'QS';

    public function __construct(public FormSubmission $submission) {}

    public function via(object $notifiable): array
    {
        return ['telegram'];
    }

    public function toTelegram(object $notifiable): TelegramMessage
    {
        if ($this->isQuickSighting()) {
            return $this->quickSightingMessage();
        }

        $username = $this->submission->user->name ?? 'N/A';
        $createdAt = $this->submission->created_at?->format('d/m/Y H:i') ?? 'N/A';

        return TelegramMessage::create()
            ->line('📄 *Nuevo Formulario Enviado*')
            ->line("🗂️ *Tipo:* {$this->submission->type}")
            ->line("🎫 *Token:* {$this->submission->event_id}")
            ->line("👤 *Usuario:* {$username}")
            ->line("🕒 *Fecha:* {$createdAt} hs")
            ->button('Ver formularios', route('admin.submissions.index'));
    }

    private function isQuickSighting(): bool
    {
        return $this->submission->type === self::QUICK_SIGHTING_TYPE;
    }

    /**
     * A quick sighting only reaches the matching engine once it becomes a seen
     * post. Signed-in sighters are processed automatically; anonymous ones wait
     * for a moderator, so the message says so and links straight to the screen.
     */
    private function quickSightingMessage(): TelegramMessage
    {
        $createdAt = $this->submission->created_at?->format('d/m/Y H:i') ?? 'N/A';
        $isAnonymous = $this->submission->user_id === null;
        $isInjured = (bool) $this->submission->fromPayload('pet_injured');
        $canHoldSoon = (bool) $this->submission->fromPayload('can_hold_soon');

        return TelegramMessage::create()
            ->line($isInjured || $canHoldSoon ? '🚨 *Nuevo avistamiento rápido (urgente)*' : '👀 *Nuevo avistamiento rápido*')
            ->when($isInjured, fn (TelegramMessage $message) => $message->line('🩹 *Está herida*'))
            ->when($canHoldSoon, fn (TelegramMessage $message) => $message
                ->line('⏱️ *Puede retenerla 10 minutos si aparece su familia*')
                ->line('📞 '.TelegramMarkdown::escape(trim($this->submission->fromPayload('holder_name').' · '.$this->submission->fromPayload('holder_phone'), ' ·'))))
            ->line('👤 *Usuario:* '.($this->submission->user->name ?? 'Anónimo'))
            ->line("🕒 *Fecha:* {$createdAt} hs")
            ->when($isAnonymous, fn (TelegramMessage $message) => $message
                ->line('⚠️ *Anónimo — requiere procesar* para que el motor lo cruce con los perdidos'))
            ->button('Procesar avistamiento', route('admin.quick-sightings.show', $this->submission));
    }
}
