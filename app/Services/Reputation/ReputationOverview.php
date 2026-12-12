<?php

namespace App\Services\Reputation;

use App\Enums\ReputationLevel;
use App\Models\ReputationEvent;
use App\Models\User;
use App\Settings\ReputationSettings;
use Illuminate\Support\Carbon;

/**
 * What a person reads about their own reputation: the paw, what adds up (in
 * words), what weighs against them (by category) and what is still missing
 * for the next paw. No scores and no weights, so there is nothing to game.
 */
class ReputationOverview
{
    public function __construct(
        private ReputationScorer $scorer,
        private ReputationSettings $settings,
    ) {}

    /**
     * @return array{
     *     level: ReputationLevel,
     *     pinned: bool,
     *     positives: array<int, array{label: string, count: int, last: Carbon}>,
     *     negatives: array<int, array{description: string, date: Carbon}>,
     *     steps: array<int, array{label: string, done: bool}>,
     *     next: ReputationLevel|null,
     * }
     */
    public function for(User $user): array
    {
        $standing = $this->scorer->standing($user);
        $counted = $user->reputationEvents()->whereIn('id', $standing->countedEventIds)->latest('occurred_at')->get();

        $positives = $counted
            ->filter(fn (ReputationEvent $event): bool => $this->scorer->weightOf($event) > 0)
            ->groupBy(fn (ReputationEvent $event): string => $event->signal->value)
            ->map(fn ($group): array => [
                'label' => $group->first()->signal->label(),
                'count' => $group->count(),
                'last' => $group->first()->occurred_at,
            ])
            ->values()
            ->all();

        $negatives = $counted
            ->filter(fn (ReputationEvent $event): bool => $this->scorer->weightOf($event) < 0)
            ->map(fn (ReputationEvent $event): array => [
                'description' => $event->signal->selfDescription(),
                'date' => $event->occurred_at,
            ])
            ->values()
            ->all();

        $next = match ($standing->level) {
            ReputationLevel::Restricted => ReputationLevel::Neutral,
            ReputationLevel::Neutral => ReputationLevel::Bronze,
            ReputationLevel::Bronze => ReputationLevel::Silver,
            ReputationLevel::Silver => ReputationLevel::Gold,
            ReputationLevel::Gold => null,
        };

        return [
            'level' => $standing->level,
            'pinned' => $standing->isPinned(),
            'positives' => $positives,
            'negatives' => $negatives,
            'steps' => $this->steps($standing, $next),
            'next' => $next,
        ];
    }

    /**
     * @return array<int, array{label: string, done: bool}>
     */
    private function steps(ReputationStanding $standing, ?ReputationLevel $next): array
    {
        return match ($next) {
            ReputationLevel::Neutral => [
                ['label' => 'Que el equipo revise tu caso. Podés escribirle desde el botón de abajo.', 'done' => false],
            ],
            ReputationLevel::Bronze => [
                ['label' => 'Dar una mano: publicar un aviso, reportar avistajes o votar coincidencias de otras familias.', 'done' => $standing->score >= $this->settings->bronzeScore],
            ],
            ReputationLevel::Silver => [
                ['label' => 'Sumar más colaboraciones con el tiempo.', 'done' => $standing->score >= $this->settings->silverScore],
                ['label' => 'Que otra persona confirme tu ayuda: un reencuentro, un avistaje que el equipo vinculó a un caso, tu participación en la comunidad o en una red local.', 'done' => $standing->hasConfirmedSignal],
                ['label' => "Tener la cuenta hace al menos {$this->settings->silverMinAccountDays} días.", 'done' => $standing->isOldEnoughForSilver],
                ['label' => 'No tener sanciones vigentes.', 'done' => ! $standing->hasStaffNegative],
            ],
            ReputationLevel::Gold => [
                ['label' => 'Conocernos en persona, en una charla o una caminata solidaria del equipo.', 'done' => $standing->hasInPerson],
            ],
            default => [],
        };
    }
}
