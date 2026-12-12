<?php

namespace App\Listeners;

use App\Events\PostCheckinAnswered;
use App\Notifications\PostCheckinAnswered as PostCheckinAnsweredNotification;
use Exception;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Notification;

/**
 * Tells the moderation chat that a check-in came back, so the team reads the
 * answer without watching the board.
 */
class NotifyCheckinAnswer implements ShouldQueue
{
    public function handle(PostCheckinAnswered $event): void
    {
        $chatId = config('services.telegram-bot-api.chat_id');

        if (! $chatId) {
            return;
        }

        try {
            Notification::route('telegram', $chatId)
                ->notify(new PostCheckinAnsweredNotification($event->checkin, $event->answer, $event->appliedStatus));
        } catch (Exception $e) {
            logger()->error('No se pudo enviar la notificación Telegram del chequeo de estado: '.$e->getMessage());
        }
    }
}
