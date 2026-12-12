<?php

namespace App\Services\Inbox;

use App\Contracts\PetPost;
use App\Enums\ConversationKind;
use App\Enums\PetPostAbility;
use App\Enums\ReputationAction;
use App\Events\NewMessage;
use App\Models\Conversation;
use App\Models\ConversationParticipant;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Message;
use App\Models\MessageReport;
use App\Models\User;
use App\Models\UserBlock;
use App\Services\Reputation\ReputationGate;
use App\Utils\Enums\Source;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

/**
 * Every rule of the internal inbox in one place: who may open a thread, who
 * may answer, what counts as unread, and what happens when a line is sent.
 * Controllers only translate requests into these calls.
 */
class Inbox
{
    public function __construct(
        private readonly MessageRiskDetector $riskDetector,
        private readonly ReputationGate $reputation,
    ) {}

    /**
     * Why the member cannot open a new thread about the post, or null when they can.
     */
    public function startBlocker(User $user, PetPost&Model $post): ?string
    {
        if ($user->can(PetPostAbility::Manage, $post)) {
            return 'Esta publicación es tuya.';
        }

        if ($post->getAttribute('source') === Source::Partner) {
            return 'Este caso lo publica otra plataforma: escribí desde el enlace al caso original.';
        }

        if ($this->reputation->denies($user, ReputationAction::StartConversation)) {
            return ReputationGate::BLOCKED_MESSAGE;
        }

        if (in_array($post->getAttribute('status'), Conversation::CLOSED_POST_STATUSES, true)) {
            return 'Esta publicación ya está cerrada y no recibe mensajes nuevos.';
        }

        $owner = $post->getRelationValue('user');

        if ($owner instanceof User && UserBlock::between($user, $owner)) {
            return 'No podés enviar mensajes a esta publicación.';
        }

        return null;
    }

    public function existingThreadAbout(User $user, PetPost&Model $post): ?Conversation
    {
        return Conversation::query()
            ->where('kind', ConversationKind::Post)
            ->whereMorphedTo('subject', $post)
            ->where('starter_id', $user->id)
            ->first();
    }

    /**
     * Opens (or reuses) the member's thread about a post and sends the first line.
     */
    public function startAbout(User $user, PetPost&Model $post, string $body): Conversation
    {
        $conversation = DB::transaction(function () use ($user, $post): Conversation {
            $conversation = $this->existingThreadAbout($user, $post) ?? Conversation::create([
                'kind' => ConversationKind::Post,
                'subject_type' => $post->getMorphClass(),
                'subject_id' => $post->getKey(),
                'starter_id' => $user->id,
            ]);

            $this->seat($conversation, $user);

            foreach ($this->familyOf($post) as $manager) {
                $this->seat($conversation, $manager);
            }

            return $conversation;
        });

        $this->send($conversation, $user, $body);

        return $conversation;
    }

    /**
     * A member has a single ongoing channel with the team.
     */
    public function teamThreadFor(User $user): Conversation
    {
        $conversation = Conversation::query()->firstOrCreate(
            ['kind' => ConversationKind::Staff, 'starter_id' => $user->id],
        );

        $this->seat($conversation, $user);

        return $conversation;
    }

    /**
     * Why the member cannot answer in the thread, or null when they can.
     */
    public function replyBlocker(Conversation $conversation, User $user, bool $asStaff = false): ?string
    {
        if ($conversation->isLegacy()) {
            return 'Este mensaje es anterior a la bandeja de conversaciones y no admite respuestas.';
        }

        if ($asStaff) {
            return $conversation->isStaffThread() && $user->can('manage messages')
                ? null
                : 'Solo podés leer esta conversación.';
        }

        if (! $conversation->participantFor($user) instanceof ConversationParticipant) {
            return 'Solo podés leer esta conversación.';
        }

        if ($conversation->isPostThread()) {
            if ($conversation->pet() === null) {
                return 'La publicación ya no existe, así que la conversación quedó cerrada.';
            }

            $counterpart = $conversation->counterpartOf($user);

            if ($counterpart instanceof User && UserBlock::between($user, $counterpart)) {
                return 'Esta conversación ya no admite respuestas.';
            }
        }

        return null;
    }

    public function send(Conversation $conversation, User $author, string $body, bool $asStaff = false): Message
    {
        $message = DB::transaction(function () use ($conversation, $author, $body, $asStaff): Message {
            $message = new Message([
                'conversation_id' => $conversation->id,
                'user_id' => $author->id,
                'sent_as_staff' => $asStaff,
                'body' => trim($body),
                'flags' => $this->riskDetector->flagsFor($body) ?: null,
            ]);

            $message->messageable()->associate($conversation->post() ?? $conversation);
            $message->save();

            $conversation->forceFill(['last_message_at' => $message->created_at])->save();

            $conversation->participants()
                ->where('user_id', '!=', $author->id)
                ->whereNotNull('archived_at')
                ->update(['archived_at' => null]);

            if ($asStaff) {
                $conversation->forceFill(['staff_last_read_message_id' => $message->id])->save();
            } else {
                $conversation->participants()
                    ->where('user_id', $author->id)
                    ->update(['last_read_message_id' => $message->id, 'archived_at' => null]);
            }

            return $message;
        });

        $conversation->unsetRelation('participants');

        event(new NewMessage($message));

        return $message;
    }

    public function markRead(Conversation $conversation, User $user): void
    {
        $latestId = $conversation->messages()->max('id');

        if ($latestId === null) {
            return;
        }

        $conversation->participants()
            ->where('user_id', $user->id)
            ->update(['last_read_message_id' => $latestId]);
    }

    public function markReadByStaff(Conversation $conversation): void
    {
        $conversation->forceFill(['staff_last_read_message_id' => $conversation->messages()->max('id')])->save();
    }

    /**
     * Puts the thread back in the team's pile by un-reading its newest member line.
     */
    public function markUnreadByStaff(Conversation $conversation): void
    {
        $latestMemberLine = $conversation->messages()->where('sent_as_staff', false)->max('id');

        $conversation->forceFill([
            'staff_last_read_message_id' => $latestMemberLine !== null ? $latestMemberLine - 1 : null,
        ])->save();
    }

    public function setArchived(Conversation $conversation, User $user, bool $archived): void
    {
        $conversation->participants()
            ->where('user_id', $user->id)
            ->update(['archived_at' => $archived ? now() : null]);
    }

    /**
     * Threads with at least one line the member has not seen: what the envelope counts.
     */
    public function unreadThreadCount(User $user): int
    {
        return ConversationParticipant::query()
            ->where('user_id', $user->id)
            ->whereExists(function (QueryBuilder $query) use ($user) {
                $query->from('messages')
                    ->whereColumn('messages.conversation_id', 'conversation_participants.conversation_id')
                    ->whereRaw('messages.id > coalesce(conversation_participants.last_read_message_id, 0)')
                    ->where(function (QueryBuilder $q) use ($user) {
                        $q->whereNull('messages.user_id')
                            ->orWhere('messages.user_id', '!=', $user->id)
                            ->orWhere('messages.sent_as_staff', true);
                    });
            })
            ->count();
    }

    /**
     * Gives the member a seat in threads about posts that were linked to their
     * account after the thread started (a guest post claimed later, say).
     */
    public function claimOwnedPostThreads(User $user): void
    {
        $owned = [];

        foreach (['lostPets', 'foundPets', 'seenPets'] as $relation) {
            $posts = $user->{$relation}()->get(['id']);

            if ($posts->isNotEmpty()) {
                $owned[$posts->first()->getMorphClass()] = $posts->modelKeys();
            }
        }

        if ($owned === []) {
            return;
        }

        Conversation::query()
            ->whereIn('kind', [ConversationKind::Post, ConversationKind::Legacy])
            ->where(function (Builder $query) use ($owned) {
                foreach ($owned as $type => $ids) {
                    $query->orWhere(fn (Builder $q) => $q->where('subject_type', $type)->whereIn('subject_id', $ids));
                }
            })
            ->whereDoesntHave('participants', fn (Builder $q) => $q->where('user_id', $user->id))
            ->each(fn (Conversation $conversation) => $this->seat($conversation, $user));
    }

    /**
     * A new co-manager reads and answers every thread about the post, past ones included.
     */
    public function seatInPostThreads(User $user, PetPost&Model $post): void
    {
        $this->postThreads($post)
            ->whereDoesntHave('participants', fn (Builder $q) => $q->where('user_id', $user->id))
            ->each(fn (Conversation $conversation) => $this->seat($conversation, $user));
    }

    /**
     * A co-manager who leaves stops seeing the post's threads, except one they
     * started themselves before joining. What they wrote stays.
     */
    public function unseatFromPostThreads(User $user, PetPost&Model $post): void
    {
        ConversationParticipant::query()
            ->where('user_id', $user->id)
            ->whereIn('conversation_id', $this->postThreads($post)->where('starter_id', '!=', $user->id)->select('id'))
            ->delete();
    }

    public function block(User $blocker, User $blocked): void
    {
        UserBlock::query()->firstOrCreate(['blocker_id' => $blocker->id, 'blocked_id' => $blocked->id]);
    }

    public function unblock(User $blocker, User $blocked): void
    {
        UserBlock::query()->where('blocker_id', $blocker->id)->where('blocked_id', $blocked->id)->delete();
    }

    public function hasBlocked(User $blocker, User $blocked): bool
    {
        return UserBlock::query()->where('blocker_id', $blocker->id)->where('blocked_id', $blocked->id)->exists();
    }

    /**
     * @return ?MessageReport The new report, or null when the member had already reported it.
     */
    public function report(Message $message, User $reporter, ?string $reason): ?MessageReport
    {
        $report = MessageReport::query()->firstOrCreate(
            ['message_id' => $message->id, 'reporter_id' => $reporter->id],
            ['reason' => $reason],
        );

        return $report->wasRecentlyCreated ? $report : null;
    }

    /**
     * @return Builder<Conversation>
     */
    private function postThreads(PetPost&Model $post): Builder
    {
        return Conversation::query()
            ->whereIn('kind', [ConversationKind::Post, ConversationKind::Legacy])
            ->whereMorphedTo('subject', $post);
    }

    /**
     * @return iterable<int, User>
     */
    private function familyOf(PetPost&Model $post): iterable
    {
        if ($post instanceof LostPet || $post instanceof FoundPet) {
            return $post->managers();
        }

        $owner = $post->getRelationValue('user');

        return $owner instanceof User ? [$owner] : [];
    }

    private function seat(Conversation $conversation, User $user): void
    {
        ConversationParticipant::query()->firstOrCreate([
            'conversation_id' => $conversation->id,
            'user_id' => $user->id,
        ]);
    }
}
