<?php

namespace App\Console\Commands\Background;

use App\Models\MatchCase;
use App\Models\MatchCaseParticipant;
use App\Services\MatchCase\MatchCaseFlow;
use App\Services\MatchCase\MatchCaseNotifier;
use App\Services\MatchCase\MatchCaseRecorder;
use App\Utils\Enums\MatchCaseDecision;
use App\Utils\Enums\MatchCaseEventType;
use App\Utils\Enums\MatchCaseState;
use App\Utils\Enums\PostStatus;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;

/**
 * Keeps open cases moving: one reminder, then expiry; verification threads get
 * a longer leash while they are alive, and a case whose posts left the active
 * state is closed straight away.
 */
class ProcessMatchCases extends Command
{
    protected $signature = 'app:process-match-cases';

    protected $description = 'Send coincidence reminders, expire stale cases and close the ones whose posts ended';

    public function handle(MatchCaseFlow $flow, MatchCaseNotifier $notifier, MatchCaseRecorder $recorder): int
    {
        $this->closeCasesWithInactivePosts($flow);
        $this->remindPendingCases($notifier, $recorder);
        $this->expirePendingCases($flow);
        $this->expireIdleVerifications($flow);
        $this->flagLoneConfirmations($notifier, $recorder);

        return self::SUCCESS;
    }

    private function closeCasesWithInactivePosts(MatchCaseFlow $flow): void
    {
        $this->openCases()
            ->with(['lostPet', 'foundPet'])
            ->get()
            ->filter(function (MatchCase $matchCase): bool {
                return $matchCase->lostPet?->status !== PostStatus::ACTIVE->value
                    || $matchCase->foundPet?->status !== PostStatus::ACTIVE->value;
            })
            ->each(function (MatchCase $matchCase) use ($flow): void {
                $flow->closeForTerminatedPost($matchCase);
                $this->line("Caso {$matchCase->id} cerrado: alguna publicación dejó de estar activa");
            });
    }

    private function remindPendingCases(MatchCaseNotifier $notifier, MatchCaseRecorder $recorder): void
    {
        $days = (int) config('biz.match_cases.reminder_days', 5);

        MatchCase::query()
            ->where('state', MatchCaseState::Pending)
            ->whereNull('last_reminder_at')
            ->whereNotNull('notified_at')
            ->where('notified_at', '<=', now()->subDays($days))
            ->with('participants')
            ->get()
            ->each(function (MatchCase $matchCase) use ($notifier, $recorder): void {
                $silent = $matchCase->participants
                    ->filter(fn (MatchCaseParticipant $participant): bool => $participant->decision === MatchCaseDecision::None);

                foreach ($silent as $participant) {
                    $notifier->remind($matchCase, $participant);
                }

                $matchCase->forceFill(['last_reminder_at' => now()])->save();

                $recorder->record($matchCase, MatchCaseEventType::Reminded, null, null, [
                    'detail' => 'les recordamos que falta su respuesta',
                ]);
            });
    }

    private function expirePendingCases(MatchCaseFlow $flow): void
    {
        MatchCase::query()
            ->where('state', MatchCaseState::Pending)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->get()
            ->each(function (MatchCase $matchCase) use ($flow): void {
                $flow->expire($matchCase);
                $this->line("Caso {$matchCase->id} vencido sin respuesta");
            });
    }

    /**
     * A live conversation keeps the case open; silence for long enough does not.
     */
    private function expireIdleVerifications(MatchCaseFlow $flow): void
    {
        $idleDays = (int) config('biz.match_cases.verifying_idle_days', 21);
        $threshold = now()->subDays($idleDays);

        MatchCase::query()
            ->where('state', MatchCaseState::Verifying)
            ->where('updated_at', '<=', $threshold)
            ->get()
            ->filter(function (MatchCase $matchCase) use ($threshold): bool {
                $lastMessageAt = $matchCase->messages()->max('created_at');

                return $lastMessageAt === null || $lastMessageAt <= $threshold;
            })
            ->each(function (MatchCase $matchCase) use ($flow): void {
                $flow->expire($matchCase);
                $this->line("Caso {$matchCase->id} vencido por inactividad");
            });
    }

    /**
     * One side confirmed and the other went quiet: the team takes over instead
     * of letting the case rot.
     */
    private function flagLoneConfirmations(MatchCaseNotifier $notifier, MatchCaseRecorder $recorder): void
    {
        $days = (int) config('biz.match_cases.awaiting_counterpart_days', 5);

        MatchCase::query()
            ->whereIn('state', [MatchCaseState::Pending, MatchCaseState::Verifying])
            ->whereNotNull('awaiting_counterpart_since')
            ->where('awaiting_counterpart_since', '<=', now()->subDays($days))
            ->whereDoesntHave('events', fn ($query) => $query->where('type', MatchCaseEventType::StateChanged)
                ->where('payload->flag', 'awaiting_counterpart'))
            ->with('participants')
            ->get()
            ->each(function (MatchCase $matchCase) use ($notifier, $recorder): void {
                $recorder->record($matchCase, MatchCaseEventType::StateChanged, null, null, [
                    'detail' => 'una parte confirmó y la otra no respondió: lo toma el equipo',
                    'flag' => 'awaiting_counterpart',
                ]);

                $notifier->notifyModeratorsOfStalledConfirmation($matchCase);
            });
    }

    /**
     * @return Builder<MatchCase>
     */
    private function openCases()
    {
        return MatchCase::query()->whereIn('state', array_column(MatchCaseState::openCases(), 'value'));
    }
}
