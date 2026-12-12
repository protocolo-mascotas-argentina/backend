<?php

namespace App\Listeners;

use App\Events\FormSubmitted;
use App\Notifications\NewFormSubmission;
use Exception;
use Illuminate\Support\Facades\Notification;

class NotifyNewFormSubmission
{
    public function handle(FormSubmitted $event): void
    {
        logger()->info('Nuevo Formulario Enviado');

        $submission = $event->submission;
        $user = $submission->user ?? null;
        $type = $submission->type ?? 'desconocido';

        activity()
            ->causedBy($user)
            ->performedOn($submission)
            ->withProperties(['type' => 'info'])
            ->log("completó el formulario {$type}");

        try {
            $chatId = config('services.telegram-bot-api.chat_id');
            if ($chatId) {
                Notification::route('telegram', $chatId)
                    ->notify(new NewFormSubmission($submission));
            }
        } catch (Exception $e) {
            logger()->error('Error enviando notificación Telegram del FormSubmission: '.$e->getMessage());
        }
    }
}
