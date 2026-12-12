<?php

namespace App\Policies;

use App\Models\Conversation;
use App\Models\ConversationParticipant;
use App\Models\User;
use App\Services\Inbox\Inbox;

/**
 * Members read the threads they sit in. Moderators may read any thread from
 * the admin side; answering is decided by {@see Inbox::replyBlocker()}.
 */
class ConversationPolicy
{
    public function view(User $user, Conversation $conversation): bool
    {
        return $conversation->participantFor($user) instanceof ConversationParticipant;
    }

    public function moderate(User $user, Conversation $conversation): bool
    {
        return $user->can('manage messages');
    }
}
