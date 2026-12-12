<?php

namespace App\Services\MatchCase;

use App\Models\MatchCase;
use App\Models\MatchCaseParticipant;
use App\Models\User;
use App\Utils\Enums\MatchCaseEventType;
use App\Utils\WhatsApp\WhatsAppLinkGenerator;
use App\Utils\WhatsApp\WhatsappNumber;

/**
 * The contact exchange between the two families.
 *
 * A coincidence that opens hands each side the other's name, phone and email
 * straight away: waiting for a moderator to build a bridge was costing the days
 * that matter most. Everything that happens to those details afterwards — who
 * looked, who complained, when the team took them back — is written to the case
 * timeline, because both families can read it.
 */
class MatchCaseContacts
{
    public function __construct(
        private readonly MatchCaseRecorder $recorder,
        private readonly MatchCaseNotifier $notifier,
    ) {}

    public function reveal(MatchCase $matchCase, ?User $actor = null): void
    {
        $matchCase->forceFill([
            'contacts_revealed_at' => $matchCase->contacts_revealed_at ?? now(),
            'contacts_hidden_at' => null,
            'contacts_hidden_by_user_id' => null,
        ])->save();

        $this->recorder->record($matchCase, MatchCaseEventType::ContactsRevealed, $actor, null, [
            'detail' => 'cada parte puede ver el nombre, el teléfono y el correo de la otra',
        ]);

        activity()
            ->causedBy($actor)
            ->performedOn($matchCase)
            ->withProperties(['type' => 'info'])
            ->log('compartió los datos de contacto de una coincidencia');
    }

    public function hide(MatchCase $matchCase, User $moderator, ?string $note = null): void
    {
        if (! $matchCase->contactsAreVisible()) {
            return;
        }

        $matchCase->forceFill([
            'contacts_hidden_at' => now(),
            'contacts_hidden_by_user_id' => $moderator->id,
        ])->save();

        $this->recorder->record($matchCase, MatchCaseEventType::ContactsHidden, $moderator, null, [
            'detail' => $note ?: 'el equipo dejó de mostrar los datos de contacto',
        ]);

        activity()
            ->causedBy($moderator)
            ->performedOn($matchCase)
            ->withProperties(['type' => 'warning'])
            ->log('ocultó los datos de contacto de una coincidencia');
    }

    public function areVisible(MatchCase $matchCase): bool
    {
        return $matchCase->contactsAreVisible();
    }

    public function cardFor(?MatchCaseParticipant $participant): ?MatchCaseContactCard
    {
        if (! $participant instanceof MatchCaseParticipant) {
            return null;
        }

        $contact = $participant->contact;
        $mobile = $contact?->mobile ?: $participant->mobile;
        $email = $contact?->email ?: ($participant->email ?: $participant->user?->email);
        $whatsapp = WhatsappNumber::from($mobile);

        return new MatchCaseContactCard(
            $participant->displayName(),
            $mobile ?: null,
            $email ?: null,
            $whatsapp === '' ? null : (new WhatsAppLinkGenerator)->generateLink($whatsapp),
        );
    }

    /**
     * The first time a family opens the panel is worth a line in the timeline;
     * every reload after that is not.
     */
    public function recordView(MatchCase $matchCase, MatchCaseParticipant $participant): void
    {
        if ($participant->contacts_seen_at !== null) {
            return;
        }

        $participant->forceFill(['contacts_seen_at' => now()])->save();

        $this->recorder->record($matchCase, MatchCaseEventType::ContactsSeen, null, $participant, [
            'detail' => $participant->displayName().' abrió los datos de la otra parte',
        ]);

        activity()
            ->causedBy($participant->user)
            ->performedOn($matchCase)
            ->withProperties(['type' => 'info', 'participant_id' => $participant->id])
            ->log('vio los datos de contacto de una coincidencia');
    }

    public function reportAbuse(MatchCase $matchCase, ?MatchCaseParticipant $participant, string $note): void
    {
        $matchCase->forceFill(['abuse_reported_at' => now()])->save();

        $this->recorder->record($matchCase, MatchCaseEventType::AbuseReported, null, $participant, [
            'detail' => $note,
        ]);

        activity()
            ->causedBy($participant?->user)
            ->performedOn($matchCase)
            ->withProperties(['type' => 'danger', 'participant_id' => $participant?->id])
            ->log('reportó un problema en una coincidencia');

        $this->notifier->notifyAbuseReported($matchCase, $participant);
    }
}
