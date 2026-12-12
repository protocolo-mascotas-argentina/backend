<?php

namespace App\Services\ReviewList;

use App\Enums\NotificationType;
use App\Enums\ReviewListDecision;
use App\Models\MatchCase;
use App\Models\PetComparison;
use App\Models\PetSightseeing;
use App\Models\ReviewListEntry;
use App\Models\ReviewListRecipient;
use App\Models\ReviewListResponse;
use App\Models\User;
use App\Notifications\ReviewListConfirmedTelegram;
use App\Services\MatchCase\MatchCaseGate;
use App\Services\Notifications\UserNotifier;
use App\Utils\Enums\MatchCaseDecisionReason;
use Illuminate\Support\Facades\Notification;
use Throwable;

/**
 * A family's answer about one pair, and everything it sets in motion.
 *
 * Recipients are always the families behind the posts, so their answer weighs
 * more than any community vote: a "no" settles the pair for good, and a "yes"
 * from both sides of a lost↔found pair opens the coincidence process.
 */
class ReviewListResponder
{
    public function __construct(
        private readonly MatchCaseGate $gate,
        private readonly UserNotifier $notifier,
    ) {}

    public function mayRespond(ReviewListRecipient $recipient, ReviewListEntry $entry): bool
    {
        return $recipient->reviewList->isAlive()
            && $recipient->post !== null
            && $entry->review_list_id === $recipient->review_list_id
            && $entry->involves($recipient->post)
            && $entry->isOpen();
    }

    public function record(
        ReviewListRecipient $recipient,
        ReviewListEntry $entry,
        ReviewListDecision $decision,
        ?MatchCaseDecisionReason $reason = null,
        ?string $note = null,
    ): bool {
        if (! $this->mayRespond($recipient, $entry)) {
            return false;
        }

        ReviewListResponse::query()->updateOrCreate([
            'review_list_entry_id' => $entry->id,
            'review_list_recipient_id' => $recipient->id,
        ], [
            'decision' => $decision,
            'reason' => $decision->requiresReason() ? $reason : null,
            'note' => $note,
            'decided_at' => now(),
        ]);

        /** @var PetComparison|PetSightseeing $pair */
        $pair = $entry->pairable;

        $this->syncVote($recipient->user, $pair, $decision);

        if ($decision === ReviewListDecision::Discard) {
            $pair->forceFill(['owner_dismissed_at' => $pair->owner_dismissed_at ?? now()])->saveQuietly();
        }

        $matchCase = null;

        if ($decision === ReviewListDecision::Confirm) {
            $matchCase = $this->openCaseIfBothConfirmed($recipient, $entry);
            $this->alertTeam($recipient, $entry, $matchCase instanceof MatchCase);
        }

        $this->notifyCurator($recipient, $entry, $decision);

        activity()
            ->causedBy($recipient->user)
            ->performedOn($recipient->reviewList)
            ->withProperties([
                'type' => 'info',
                'recipient_id' => $recipient->id,
                'entry_id' => $entry->id,
                'decision' => $decision->value,
            ])
            ->log('respondió una coincidencia de una lista de revisión');

        return true;
    }

    /**
     * The answer also lands on the pair as a vote when the family has an
     * account, so /similitudes reflects it. An "unsure" takes no side.
     */
    private function syncVote(?User $user, PetComparison|PetSightseeing $pair, ReviewListDecision $decision): void
    {
        if (! $user instanceof User) {
            return;
        }

        match ($decision) {
            ReviewListDecision::Confirm => $user->upVote($pair),
            ReviewListDecision::Discard => $user->downVote($pair),
            ReviewListDecision::Unsure => $user->cancelVote($pair),
        };
    }

    /**
     * The other family may have answered from its own list, so every list
     * holding this same pair counts.
     */
    private function openCaseIfBothConfirmed(ReviewListRecipient $recipient, ReviewListEntry $entry): ?MatchCase
    {
        $pair = $entry->pairable;

        if (! $pair instanceof PetComparison) {
            return null;
        }

        $counterpart = $entry->otherSideOf($recipient->post);

        if ($counterpart === null) {
            return null;
        }

        $counterpartConfirmed = ReviewListResponse::query()
            ->where('decision', ReviewListDecision::Confirm->value)
            ->whereHas('entry', fn ($query) => $query
                ->where('pairable_type', $pair->getMorphClass())
                ->where('pairable_id', $pair->id))
            ->whereHas('recipient', fn ($query) => $query
                ->where('post_type', $counterpart->getMorphClass())
                ->where('post_id', $counterpart->getKey()))
            ->exists();

        if (! $counterpartConfirmed) {
            return null;
        }

        return $this->gate->promoteOnMutualConfirmation($pair);
    }

    private function alertTeam(ReviewListRecipient $recipient, ReviewListEntry $entry, bool $caseOpened): void
    {
        $chatId = config('services.telegram-bot-api.chat_id');

        if (! $chatId) {
            return;
        }

        try {
            Notification::route('telegram', $chatId)
                ->notify(new ReviewListConfirmedTelegram($recipient, $entry, $caseOpened));
        } catch (Throwable $e) {
            logger()->error('Failed to send review list confirmation to telegram.', [
                'recipient_id' => $recipient->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    private function notifyCurator(ReviewListRecipient $recipient, ReviewListEntry $entry, ReviewListDecision $decision): void
    {
        $curator = $recipient->reviewList->creator;

        if (! $curator instanceof User) {
            return;
        }

        $this->notifier->send(
            $curator,
            NotificationType::ReviewListUpdate,
            "{$recipient->displayName()} respondió {$entry->reference()}",
            "{$decision->label()} · {$recipient->reviewList->reference()} {$recipient->reviewList->title}",
            route('admin.review-lists.show', $recipient->reviewList),
        );
    }
}
