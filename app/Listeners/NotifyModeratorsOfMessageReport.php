<?php

namespace App\Listeners;

use App\Enums\NotificationType;
use App\Events\MessageReported;
use App\Models\User;
use App\Notifications\MessageReportedTelegram;
use App\Services\Notifications\UserNotifier;
use Exception;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Exceptions\PermissionDoesNotExist;

/**
 * A reported message lands in the moderation queue of everyone who works the
 * inbox, and in the team's Telegram chat.
 */
class NotifyModeratorsOfMessageReport
{
    public function __construct(private readonly UserNotifier $notifier) {}

    public function handle(MessageReported $event): void
    {
        $conversationId = $event->report->message->conversation_id;

        foreach ($this->moderators() as $moderator) {
            $this->notifier->send(
                $moderator,
                NotificationType::ModerationQueue,
                'Mensaje privado reportado',
                'Un miembro reportó un mensaje que recibió en la bandeja.',
                $conversationId !== null ? route('admin.messages.show', $conversationId) : route('admin.messages.index'),
            );
        }

        try {
            Notification::route('telegram', config('services.telegram-bot-api.chat_id'))->notify(new MessageReportedTelegram($event->report));
        } catch (Exception $e) {
            logger()->error('Could not deliver Telegram message for a message report: '.$e->getMessage());
        }
    }

    /**
     * @return Collection<int, User>
     */
    private function moderators(): Collection
    {
        try {
            return User::query()->permission('manage messages')->get();
        } catch (PermissionDoesNotExist) {
            return collect();
        }
    }
}
