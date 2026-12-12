<?php

namespace App\Services\MatchCase;

use App\Events\PetReunited;
use App\Models\MatchCase;
use App\Models\MatchCaseMessage;
use App\Models\MatchCaseParticipant;
use App\Models\Pet;
use App\Models\ReunitedPet;
use App\Models\User;
use App\Utils\Enums\MatchCaseCloseReason;
use App\Utils\Enums\MatchCaseDecision;
use App\Utils\Enums\MatchCaseDecisionReason;
use App\Utils\Enums\MatchCaseEventType;
use App\Utils\Enums\MatchCaseState;
use App\Utils\Enums\PostStatus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The state machine behind a coincidence.
 *
 * Only this class moves a case between states, so the rules the families were
 * promised hold everywhere: a discard closes the case unless the other side
 * already engaged, and a mutual confirmation never closes anything by itself —
 * it waits for a moderator.
 */
class MatchCaseFlow
{
    public function __construct(
        private readonly MatchCaseRecorder $recorder,
        private readonly MatchCaseNotifier $notifier,
    ) {}

    /**
     * Records one side's answer and moves the case accordingly.
     */
    public function recordDecision(
        MatchCase $matchCase,
        MatchCaseParticipant $participant,
        MatchCaseDecision $decision,
        ?MatchCaseDecisionReason $reason = null,
        ?string $note = null,
        ?User $actor = null,
    ): MatchCase {
        if (! $matchCase->isOpen()) {
            return $matchCase;
        }

        $onBehalf = $actor instanceof User && $actor->id !== $participant->user_id;

        $participant->forceFill([
            'decision' => $decision,
            'decision_reason' => $reason,
            'decision_note' => $note,
            'decided_at' => now(),
            'acted_by_user_id' => $onBehalf ? $actor->id : null,
        ])->save();

        $matchCase->load('participants');

        $this->recorder->record($matchCase, MatchCaseEventType::DecisionRecorded, $actor, $participant, [
            'detail' => $participant->displayName().' — '.$decision->label()
                .($reason instanceof MatchCaseDecisionReason ? ' ('.$reason->label().')' : ''),
            'decision' => $decision->value,
            'on_behalf' => $onBehalf,
        ]);

        match ($decision) {
            MatchCaseDecision::Discard => $this->applyDiscard($matchCase, $participant),
            MatchCaseDecision::Verify => $this->applyVerify($matchCase),
            MatchCaseDecision::Confirm => $this->applyConfirm($matchCase),
            MatchCaseDecision::None => null,
        };

        $matchCase->refresh()->load('participants');

        $this->notifier->notifyDecision($matchCase, $participant);

        return $matchCase;
    }

    public function postMessage(
        MatchCase $matchCase,
        string $body,
        ?MatchCaseParticipant $participant = null,
        ?User $author = null,
        ?MatchCaseParticipant $onBehalfOf = null,
    ): MatchCaseMessage {
        $message = $matchCase->messages()->create([
            'body' => $body,
            'participant_id' => $participant?->id,
            'posted_by_user_id' => $author?->id,
            'on_behalf_of_participant_id' => $onBehalfOf?->id,
        ]);

        if ($matchCase->state === MatchCaseState::Pending) {
            $this->changeState($matchCase, MatchCaseState::Verifying, $author);
        }

        $this->recorder->record($matchCase, MatchCaseEventType::MessagePosted, $author, $participant ?? $onBehalfOf, [
            'detail' => Str::limit($body, 80),
        ]);

        $matchCase->load('participants');

        $this->notifier->notifyMessage($matchCase, $message);

        return $message;
    }

    /**
     * A moderator turns a mutual confirmation into an actual reunion: only here
     * is a ReunitedPet created and both posts closed.
     */
    public function finalizeReunion(MatchCase $matchCase, User $moderator): ?ReunitedPet
    {
        if ($matchCase->state !== MatchCaseState::ReunionPending) {
            return null;
        }

        $lostPet = $matchCase->lostPet;
        $foundPet = $matchCase->foundPet;
        $reference = $lostPet ?: $foundPet;
        $reunitedAt = now();

        $reunitedPet = DB::transaction(function () use ($matchCase, $lostPet, $foundPet, $reference, $reunitedAt): ReunitedPet {
            $reunitedPet = ReunitedPet::create([
                'token' => 'MC-'.$matchCase->id.'-'.Str::random(12),
                'species' => $reference?->species,
                'gender' => $reference?->gender,
                'pet_name' => $reference?->pet_name,
                'reunited_at' => $reunitedAt,
                'reported_at' => $reunitedAt,
                'source' => 'mision_mascota',
                'lost_id' => $lostPet?->id,
                'found_id' => $foundPet?->id,
            ]);

            foreach (array_filter([$lostPet, $foundPet]) as $post) {
                $post->status = PostStatus::REUNITED->value;
                $post->reunited_pet_id = $reunitedPet->id;
                $post->reunited_at = $reunitedAt;
                $post->save();
            }

            $matchCase->forceFill([
                'state' => MatchCaseState::ClosedReunited,
                'close_reason' => MatchCaseCloseReason::Reunited,
                'closed_at' => now(),
                'reunited_pet_id' => $reunitedPet->id,
                'awaiting_counterpart_since' => null,
            ])->save();

            return $reunitedPet;
        });

        $this->recorder->record($matchCase, MatchCaseEventType::ReunionFinalized, $moderator, null, [
            'detail' => 'las publicaciones quedaron cerradas como reencuentro',
        ]);

        activity()
            ->causedBy($moderator)
            ->performedOn($matchCase)
            ->withProperties(['type' => 'success', 'reunited_pet_id' => $reunitedPet->id])
            ->log('confirmó un reencuentro desde una coincidencia');

        $matchCase->load('participants');
        $this->notifier->notifyReunionFinalized($matchCase);

        $pet = $reference?->petable;

        event(new PetReunited(
            $reunitedPet,
            $pet instanceof Pet ? $pet : null,
            $moderator,
            array_values(array_filter([$lostPet, $foundPet])),
        ));

        return $reunitedPet;
    }

    /**
     * The reunion did not hold up: the case goes back to verification instead
     * of dying, so the families can keep talking.
     */
    public function rejectReunion(MatchCase $matchCase, User $moderator, ?string $note = null): MatchCase
    {
        if ($matchCase->state !== MatchCaseState::ReunionPending) {
            return $matchCase;
        }

        $this->changeState($matchCase, MatchCaseState::Verifying, $moderator);

        $this->recorder->record($matchCase, MatchCaseEventType::ReunionRejected, $moderator, null, [
            'detail' => $note ?: 'el equipo no pudo confirmar el reencuentro',
        ]);

        return $matchCase->refresh();
    }

    public function reopen(MatchCase $matchCase, User $moderator): MatchCase
    {
        if ($matchCase->isOpen()) {
            return $matchCase;
        }

        $matchCase->participants()->update([
            'decision' => MatchCaseDecision::None->value,
            'decision_reason' => null,
            'decision_note' => null,
            'decided_at' => null,
            'acted_by_user_id' => null,
        ]);

        $matchCase->forceFill([
            'state' => MatchCaseState::Pending,
            'closed_at' => null,
            'close_reason' => null,
            'awaiting_counterpart_since' => null,
            'expires_at' => now()->addDays((int) config('biz.match_cases.expiry_days', 14)),
        ])->save();

        $this->recorder->record($matchCase, MatchCaseEventType::Reopened, $moderator, null, [
            'detail' => 'un moderador volvió a abrir el caso',
        ]);

        activity()
            ->causedBy($moderator)
            ->performedOn($matchCase)
            ->withProperties(['type' => 'info'])
            ->log('reabrió una coincidencia');

        return $matchCase->refresh()->load('participants');
    }

    public function cancel(MatchCase $matchCase, User $moderator, ?string $note = null): MatchCase
    {
        return $this->close($matchCase, MatchCaseState::Cancelled, MatchCaseCloseReason::Cancelled, $moderator, $note);
    }

    public function expire(MatchCase $matchCase): MatchCase
    {
        return $this->close($matchCase, MatchCaseState::Expired, MatchCaseCloseReason::Expired, null, 'venció el plazo sin respuesta');
    }

    public function closeForTerminatedPost(MatchCase $matchCase): MatchCase
    {
        return $this->close(
            $matchCase,
            MatchCaseState::Cancelled,
            MatchCaseCloseReason::PostTerminated,
            null,
            'una de las publicaciones dejó de estar activa',
        );
    }

    public function close(
        MatchCase $matchCase,
        MatchCaseState $state,
        MatchCaseCloseReason $reason,
        ?User $actor = null,
        ?string $note = null,
    ): MatchCase {
        if (! $matchCase->isOpen()) {
            return $matchCase;
        }

        $matchCase->forceFill([
            'state' => $state,
            'close_reason' => $reason,
            'closed_at' => now(),
            'awaiting_counterpart_since' => null,
        ])->save();

        $this->recorder->record($matchCase, MatchCaseEventType::StateChanged, $actor, null, [
            'detail' => $note ?: $state->label(),
            'state' => $state->value,
        ]);

        $matchCase->refresh()->load('participants');

        if ($this->shouldAnnounceClose($reason)) {
            $this->notifier->notifyClosed($matchCase);
        }

        return $matchCase;
    }

    /**
     * A close the families were waiting on deserves a word from us. The
     * cascade that follows a post leaving the board does not: one post can
     * carry many cases and nobody needs that many goodbyes.
     */
    private function shouldAnnounceClose(MatchCaseCloseReason $reason): bool
    {
        return in_array($reason, [
            MatchCaseCloseReason::Discarded,
            MatchCaseCloseReason::Cancelled,
            MatchCaseCloseReason::Expired,
        ], true);
    }

    private function applyDiscard(MatchCase $matchCase, MatchCaseParticipant $participant): void
    {
        $counterpart = $matchCase->participantFor($participant->role->counterpart());

        $counterpartEngaged = in_array(
            $counterpart?->decision,
            [MatchCaseDecision::Verify, MatchCaseDecision::Confirm],
            true,
        );

        if ($counterpartEngaged) {
            $this->recorder->record($matchCase, MatchCaseEventType::StateChanged, null, $participant, [
                'detail' => 'una parte descartó, pero la otra ya había pedido avanzar: el caso sigue abierto',
                'state' => $matchCase->state->value,
            ]);

            return;
        }

        $this->close($matchCase, MatchCaseState::Discarded, MatchCaseCloseReason::Discarded, null, 'una de las partes descartó la coincidencia');
    }

    private function applyVerify(MatchCase $matchCase): void
    {
        if ($matchCase->state === MatchCaseState::Pending) {
            $this->changeState($matchCase, MatchCaseState::Verifying, null);
        }
    }

    private function applyConfirm(MatchCase $matchCase): void
    {
        $confirmations = $matchCase->participants
            ->where('decision', MatchCaseDecision::Confirm)
            ->count();

        if ($confirmations >= 2) {
            $this->changeState($matchCase, MatchCaseState::ReunionPending, null);
            $matchCase->forceFill(['awaiting_counterpart_since' => null])->save();

            $matchCase->load('participants');
            $this->notifier->notifyReunionPending($matchCase);

            return;
        }

        if ($matchCase->state === MatchCaseState::Pending) {
            $this->changeState($matchCase, MatchCaseState::Verifying, null);
        }

        $matchCase->forceFill(['awaiting_counterpart_since' => now()])->save();
    }

    private function changeState(MatchCase $matchCase, MatchCaseState $state, ?User $actor): void
    {
        if ($matchCase->state === $state) {
            return;
        }

        $matchCase->forceFill(['state' => $state])->save();

        $this->recorder->record($matchCase, MatchCaseEventType::StateChanged, $actor, null, [
            'detail' => $state->label(),
            'state' => $state->value,
        ]);
    }
}
