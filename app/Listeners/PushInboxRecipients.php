<?php

namespace App\Listeners;

use App\Events\NewMessage;
use App\Models\Conversation;
use App\Models\User;
use App\Services\Push\PushGate;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Pushes the other side of a thread when a line arrives. Unlike the email
 * there is no unread-burst rule: the tag is per thread, so a newer push
 * replaces the older one on the device, and the hourly cap still applies.
 */
class PushInboxRecipients implements ShouldQueue
{
    public function __construct(private readonly PushGate $gate) {}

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
            if ($participant->user instanceof User) {
                $this->gate->forInboxMessage($participant->user, $conversation);
            }
        }
    }
}
