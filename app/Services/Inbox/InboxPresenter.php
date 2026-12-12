<?php

namespace App\Services\Inbox;

use App\Enums\CaseType;
use App\Models\Conversation;
use App\Models\ConversationParticipant;
use App\Models\Message;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Turns conversations into what the inbox screens show: who is on the other
 * side, which pet it is about, and whether there is something new.
 */
class InboxPresenter
{
    private const LIST_LIMIT = 100;

    /**
     * @return Collection<int, ThreadSummary>
     */
    public function threadsFor(User $user, bool $archived = false): Collection
    {
        return Conversation::query()
            ->whereHas('participants', function (Builder $query) use ($user, $archived) {
                $query->where('user_id', $user->id)
                    ->when($archived, fn (Builder $q) => $q->whereNotNull('archived_at'), fn (Builder $q) => $q->whereNull('archived_at'));
            })
            ->whereHas('messages')
            ->with(['participants', 'latestMessage.user', 'subject.petable', 'subject.user', 'starter'])
            ->orderByDesc('last_message_at')
            ->limit(self::LIST_LIMIT)
            ->get()
            ->map(fn (Conversation $conversation): ThreadSummary => $this->forMember($conversation, $user));
    }

    public function forMember(Conversation $conversation, User $viewer): ThreadSummary
    {
        $participant = $conversation->participantFor($viewer);
        $latest = $conversation->latestMessage;

        return new ThreadSummary(
            conversation: $conversation,
            title: $this->titleFor($conversation, $viewer),
            context: $this->contextFor($conversation),
            thumbnail: $conversation->post()?->getThumbnailURL(),
            snippet: $latest instanceof Message ? Str::limit($latest->body, 90) : null,
            lastAt: $conversation->last_message_at,
            unread: $this->isUnread($latest, $participant, $viewer),
            archived: $participant?->archived_at !== null,
            url: route('inbox.show', $conversation),
        );
    }

    /**
     * Same row seen from the team's side, for the admin list.
     */
    public function forStaff(Conversation $conversation): ThreadSummary
    {
        $latest = $conversation->latestMessage;

        return new ThreadSummary(
            conversation: $conversation,
            title: $this->staffTitleFor($conversation),
            context: $this->contextFor($conversation),
            thumbnail: $conversation->post()?->getThumbnailURL(),
            snippet: $latest instanceof Message ? Str::limit($latest->body, 90) : null,
            lastAt: $conversation->last_message_at,
            unread: $conversation->isStaffThread()
                && $latest instanceof Message
                && ! $latest->sent_as_staff
                && $latest->id > (int) $conversation->staff_last_read_message_id,
            archived: false,
            url: route('admin.messages.show', $conversation),
        );
    }

    public function titleFor(Conversation $conversation, User $viewer): string
    {
        if ($conversation->isStaffThread()) {
            return 'Equipo Misión Mascota';
        }

        if ($conversation->isFamilySide($viewer)) {
            return $conversation->starter?->name
                ?: ($conversation->latestMessage?->name ?: 'Anónimo');
        }

        $petName = $conversation->pet()?->name;

        return $petName ? "Familia de {$petName}" : 'Familia de la publicación';
    }

    public function contextFor(Conversation $conversation): ?string
    {
        if ($conversation->isStaffThread()) {
            return 'Consultas y avisos del equipo';
        }

        $post = $conversation->post();
        $pet = $conversation->pet();

        if ($post === null || $pet === null) {
            return 'Publicación eliminada';
        }

        return collect([$pet->name ?: null, CaseType::from($post->kind()->value)->label(), $pet->referenceCompact()])
            ->filter()
            ->implode(' · ');
    }

    private function staffTitleFor(Conversation $conversation): string
    {
        if ($conversation->isStaffThread()) {
            return $conversation->starter?->name ?: 'Miembro';
        }

        $from = $conversation->starter?->name ?: ($conversation->latestMessage?->name ?: 'Anónimo');
        $to = $conversation->postOwner()?->name ?: 'sin cuenta';

        return "{$from} → {$to}";
    }

    private function isUnread(?Message $latest, ?ConversationParticipant $participant, User $viewer): bool
    {
        if (! $latest instanceof Message || ! $participant instanceof ConversationParticipant) {
            return false;
        }

        return ! $latest->isAuthoredBy($viewer) && $latest->id > (int) $participant->last_read_message_id;
    }
}
