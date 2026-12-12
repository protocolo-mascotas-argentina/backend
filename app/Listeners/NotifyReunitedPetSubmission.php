<?php

namespace App\Listeners;

use App\Events\ReunitedPetSubmitted;
use App\Notifications\ReunitedPetSubmissionReceived;
use Exception;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Notification;

class NotifyReunitedPetSubmission implements ShouldQueue
{
    public function handle(ReunitedPetSubmitted $event): void
    {
        $chatId = config('services.telegram-bot-api.chat_id');

        if (! $chatId) {
            return;
        }

        try {
            Notification::route('telegram', $chatId)
                ->notify(new ReunitedPetSubmissionReceived($event->submission, $event->pet, $event->pendingApproval));
        } catch (Exception $e) {
            logger()->error('Error enviando notificación Telegram de formulario de reencuentro: '.$e->getMessage());
        }
    }
}
