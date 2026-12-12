<?php

namespace App\Listeners;

use App\Enums\NotificationType;
use App\Events\NewMessage;
use App\Mail\InboxMessageReceived;
use App\Models\Conversation;
use App\Models\ConversationParticipant;
use App\Models\User;
use App\Services\Mail\OutboundMail;
use App\Services\Notifications\NotificationPreferences;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Emails the other side of a thread when a line arrives, once per unread
 * burst: while an emailed message is still unread, later ones stay quiet.
 * Person-to-person messages skip the lost-pet email gate on purpose.
 */
class EmailInboxRecipients implements ShouldQueue
{
    public function __construct(private readonly NotificationPreferences $preferences) {}

    public function handle(NewMessage $event): void
    {
        $message = $event->message;
        $conversation = $message->conversation;

        if (! $conversation instanceof Conversation || $conversation->isLegacy()) {
            return;
        }

        $recipients = $conversation->participants()
            ->with('user')
            ->when(! $message->sent_as_staff, fn ($query) => $query->where('user_id', '!=', $message->user_id))
            ->get();

        foreach ($recipients as $participant) {
            $this->notify($participant, $conversation, $message->id);
        }
    }

    private function notify(ConversationParticipant $participant, Conversation $conversation, int $messageId): void
    {
        $user = $participant->user;

        if (! $user instanceof User || blank($user->email)) {
            return;
        }

        if ($participant->hasPendingEmail()) {
            return;
        }

        if (! $this->preferences->allows($user, NotificationType::PostMessage)) {
            return;
        }

        $participant->update(['emailed_message_id' => $messageId]);

        OutboundMail::send(new InboxMessageReceived($conversation, $user), $user->email);
    }
}
