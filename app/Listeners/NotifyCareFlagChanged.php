<?php

namespace App\Listeners;

use App\Events\FoundPetCareFlagChanged;
use App\Notifications\FoundPetCareFlagChanged as FoundPetCareFlagChangedNotification;
use Exception;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Notification;

/**
 * Tells the moderation chat that a pet in tránsito needs a home or a relief
 * foster, so the team can spread the word without watching the board.
 */
class NotifyCareFlagChanged implements ShouldQueue
{
    public function handle(FoundPetCareFlagChanged $event): void
    {
        $chatId = config('services.telegram-bot-api.chat_id');

        if (! $chatId) {
            return;
        }

        try {
            Notification::route('telegram', $chatId)
                ->notify(new FoundPetCareFlagChangedNotification(
                    $event->pet,
                    $event->post,
                    $event->flag,
                    $event->raised,
                    $event->reason,
                ));
        } catch (Exception $e) {
            logger()->error('No se pudo enviar la notificación Telegram del pedido de tránsito/adopción: '.$e->getMessage());
        }
    }
}
