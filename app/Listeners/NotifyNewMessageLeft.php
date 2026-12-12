<?php

namespace App\Listeners;

use App\Events\NewMessage;
use App\Notifications\NewMessageLeft;
use Exception;
use Illuminate\Support\Facades\Notification;

/**
 * Tells the team's Telegram chat when a new thread starts. Replies inside an
 * existing thread stay out of the chat, or it would flood.
 */
class NotifyNewMessageLeft
{
    public function handle(NewMessage $event): void
    {
        $message = $event->message;

        activity()
            ->causedBy($message->user)
            ->performedOn($message->conversation ?? $message->messageable)
            ->withProperties(['type' => 'info'])
            ->log('envió un mensaje privado');

        if ($message->sent_as_staff || ! $this->startsThread($event)) {
            return;
        }

        try {
            Notification::route('telegram', config('services.telegram-bot-api.chat_id'))->notify(new NewMessageLeft($message));
        } catch (Exception $e) {
            logger()->error('Could not deliver Telegram message while storing User Inbox Message: '.$e->getMessage());
        }
    }

    private function startsThread(NewMessage $event): bool
    {
        $conversationId = $event->message->conversation_id;

        if ($conversationId === null) {
            return true;
        }

        return ! $event->message->newQuery()
            ->where('conversation_id', $conversationId)
            ->where('id', '<', $event->message->id)
            ->exists();
    }
}
