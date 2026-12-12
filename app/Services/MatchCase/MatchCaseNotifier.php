<?php

namespace App\Services\MatchCase;

use App\Enums\NotificationType;
use App\Mail\MatchCaseClosed;
use App\Mail\MatchCaseInvitation;
use App\Mail\MatchCaseReminder;
use App\Mail\MatchCaseWhatsappGroup;
use App\Models\MatchCase;
use App\Models\MatchCaseMessage;
use App\Models\MatchCaseParticipant;
use App\Models\User;
use App\Services\Mail\OutboundMail;
use App\Services\Notifications\UserNotifier;
use App\Utils\Enums\MatchCaseRole;
use Illuminate\Support\Collection;
use Spatie\Permission\Exceptions\PermissionDoesNotExist;

/**
 * Every outbound message a case produces.
 *
 * The bell is cheap and always immediate; email is capped per post per day, so
 * one lost pet matching a batch of found pets cannot flood a family's inbox.
 * Families without an account are handed to the moderators instead.
 */
class MatchCaseNotifier
{
    public function __construct(private readonly UserNotifier $notifier) {}

    public function notifyOpened(MatchCase $matchCase): void
    {
        foreach ($matchCase->participants as $participant) {
            $this->bell(
                $participant->user,
                NotificationType::MatchDetected,
                'Encontramos una posible coincidencia',
                'Revisá la comparación y decinos si es tu mascota.',
                $participant->actionUrl(),
            );

            if ($this->mayEmail($matchCase, $participant)) {
                OutboundMail::send(new MatchCaseInvitation($matchCase, $participant), $participant->email);
                $participant->forceFill(['notified_at' => now()])->save();
            }
        }

        $matchCase->forceFill(['notified_at' => now()])->save();

        if ($matchCase->participants->contains(fn (MatchCaseParticipant $participant): bool => $participant->user_id === null)) {
            $this->notifyModerators(
                $matchCase,
                'Una coincidencia necesita seguimiento manual',
                'Una de las partes no tiene cuenta: hay que contactarla y registrar su respuesta.',
            );
        }
    }

    public function remind(MatchCase $matchCase, MatchCaseParticipant $participant): void
    {
        if ($participant->email === null) {
            return;
        }

        OutboundMail::send(new MatchCaseReminder($matchCase, $participant), $participant->email);

        $this->bell(
            $participant->user,
            NotificationType::MatchCaseUpdate,
            'Nos falta tu respuesta sobre una coincidencia',
            'Decinos si descartás la coincidencia o querés verificarla.',
            $participant->actionUrl(),
        );
    }

    public function notifyDecision(MatchCase $matchCase, MatchCaseParticipant $participant): void
    {
        $counterpart = $matchCase->participantFor($participant->role->counterpart());

        $this->bell(
            $counterpart?->user,
            NotificationType::MatchCaseUpdate,
            'La otra parte respondió una coincidencia',
            $participant->decision->label().': '.$matchCase->state->label(),
            $counterpart?->actionUrl(),
        );
    }

    public function notifyMessage(MatchCase $matchCase, MatchCaseMessage $message): void
    {
        $authorParticipantId = $message->on_behalf_of_participant_id ?? $message->participant_id;

        $recipients = $matchCase->participants
            ->filter(fn (MatchCaseParticipant $participant): bool => $participant->id !== $authorParticipantId);

        foreach ($recipients as $participant) {
            $this->bell(
                $participant->user,
                NotificationType::MatchCaseUpdate,
                'Nuevo mensaje en una coincidencia',
                str($message->body)->limit(120)->toString(),
                $participant->actionUrl(),
            );
        }
    }

    public function notifyReunionPending(MatchCase $matchCase): void
    {
        $this->notifyModerators(
            $matchCase,
            'Un reencuentro espera confirmación',
            'Las dos partes confirmaron la coincidencia. Falta cerrar el reencuentro.',
        );

        foreach ($matchCase->participants as $participant) {
            $this->bell(
                $participant->user,
                NotificationType::MatchCaseUpdate,
                '¡Las dos partes confirmaron!',
                'Un moderador va a cerrar el reencuentro y a acompañarlos en la entrega.',
                $participant->actionUrl(),
            );
        }
    }

    public function notifyReunionFinalized(MatchCase $matchCase): void
    {
        foreach ($matchCase->participants as $participant) {
            $this->bell(
                $participant->user,
                NotificationType::MatchCaseUpdate,
                'Confirmamos el reencuentro',
                'Cerramos las publicaciones. Si querés, contanos la historia del reencuentro.',
                $participant->actionUrl(),
            );
        }

        $this->mailClosed($matchCase);
    }

    /**
     * A coincidence that ended without a reunion. The closing mail is not
     * capped: it is one message per case and it is the one that tells the
     * family the search goes on.
     */
    public function notifyClosed(MatchCase $matchCase): void
    {
        foreach ($matchCase->participants as $participant) {
            $this->bell(
                $participant->user,
                NotificationType::MatchCaseUpdate,
                'Cerramos una coincidencia',
                $matchCase->state->label().'. Tu publicación sigue activa y la seguimos cruzando.',
                $this->postUrl($participant),
            );
        }

        $this->mailClosed($matchCase);
    }

    /**
     * Where a family should land once the case page stops answering: their own
     * post, which is still being crossed against every new publication.
     */
    private function postUrl(MatchCaseParticipant $participant): ?string
    {
        $pet = $participant->post()?->petable;

        return $pet === null ? null : route('pet.profile', $pet);
    }

    private function mailClosed(MatchCase $matchCase): void
    {
        foreach ($matchCase->participants as $participant) {
            if ($participant->email === null) {
                continue;
            }

            OutboundMail::send(new MatchCaseClosed($matchCase, $participant), $participant->email);
        }
    }

    /**
     * Somebody flagged the contact exchange. The team has to look now, so this
     * one is never capped or batched.
     */
    public function notifyAbuseReported(MatchCase $matchCase, ?MatchCaseParticipant $reporter): void
    {
        $this->notifyModerators(
            $matchCase,
            'Reportaron un problema en una coincidencia',
            ($reporter?->displayName() ?? 'Una de las partes').' pidió que revisemos el intercambio de datos.',
        );
    }

    /**
     * One family confirmed and the other never answered: the team picks it up.
     */
    public function notifyModeratorsOfStalledConfirmation(MatchCase $matchCase): void
    {
        $this->notifyModerators(
            $matchCase,
            'Una confirmación quedó sin respuesta',
            'Una parte confirmó la coincidencia y la otra no contestó. Hay que contactarla.',
        );
    }

    public function sendWhatsappGroup(MatchCase $matchCase): void
    {
        foreach ($matchCase->participants as $participant) {
            if ($participant->email !== null) {
                OutboundMail::send(new MatchCaseWhatsappGroup($matchCase, $participant), $participant->email);
            }

            $this->bell(
                $participant->user,
                NotificationType::MatchCaseUpdate,
                'Creamos un grupo de WhatsApp',
                'Ya pueden coordinar la verificación con el equipo.',
                $participant->actionUrl(),
            );
        }
    }

    /**
     * Bell notifications only exist for registered users; families reached by
     * token simply do not get one.
     */
    private function bell(?User $user, NotificationType $type, string $title, ?string $body, ?string $url): void
    {
        if (! $user instanceof User) {
            return;
        }

        $this->notifier->send($user, $type, $title, $body, $url);
    }

    /**
     * Emails are capped per post, so a pet matching several posts on the same
     * day produces at most a handful of messages.
     */
    private function mayEmail(MatchCase $matchCase, MatchCaseParticipant $participant): bool
    {
        if ($participant->email === null) {
            return false;
        }

        $cap = (int) config('biz.match_cases.daily_email_cap', 3);
        $column = $participant->role === MatchCaseRole::Lost ? 'lost_pet_id' : 'found_pet_id';
        $postId = $participant->role === MatchCaseRole::Lost ? $matchCase->lost_pet_id : $matchCase->found_pet_id;

        $sentToday = MatchCase::query()
            ->where($column, $postId)
            ->where('id', '!=', $matchCase->id)
            ->whereDate('notified_at', now()->toDateString())
            ->count();

        return $sentToday < $cap;
    }

    private function notifyModerators(MatchCase $matchCase, string $title, string $body): void
    {
        foreach ($this->moderators() as $moderator) {
            $this->bell(
                $moderator,
                NotificationType::MatchCaseUpdate,
                $title,
                $body,
                route('admin.match-cases.show', $matchCase),
            );
        }
    }

    /**
     * Whoever may work the moderation queue, however the permission was granted.
     *
     * @return Collection<int, User>
     */
    private function moderators(): Collection
    {
        try {
            return User::query()->permission('manage posts')->get();
        } catch (PermissionDoesNotExist) {
            return collect();
        }
    }
}
