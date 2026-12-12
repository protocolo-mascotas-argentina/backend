<?php

namespace App\Services\Reputation;

use App\Enums\ReputationLevel;
use App\Enums\ReputationSignal;
use App\Models\ReputationEvent;
use App\Models\ReputationPin;
use App\Models\User;
use App\Settings\ReputationSettings;
use Illuminate\Support\Collection;

/**
 * Turns an account's ledger into a level. Every rule of the ladder lives here:
 *
 * - Con restricciones: score at or below `restrictedScore` and at least one
 *   live negative decided by staff (a crowd of blockers alone never does it).
 * - Ya colaboró: score at or above `bronzeScore`.
 * - Colaboración confirmada: score at or above `silverScore`, at least one
 *   confirmed signal, account old enough, no live negative from staff.
 * - Lo vimos en persona: all of the above plus an in-person attestation.
 *
 * A live staff pin overrides the result.
 */
class ReputationScorer
{
    public function __construct(private ReputationSettings $settings) {}

    public function standing(User $user): ReputationStanding
    {
        $events = $user->reputationEvents()->notVoided()->get();
        $pin = $user->reputationPin()->with('pinner')->first();

        return $this->evaluate($user, $events, $pin?->isActive() ? $pin : null);
    }

    public function isLive(ReputationEvent $event): bool
    {
        if ($event->isVoided()) {
            return false;
        }

        if ($event->expires_at !== null) {
            return $event->expires_at->isFuture();
        }

        if ($event->permanent || $event->signal->neverExpires()) {
            return true;
        }

        $months = $event->signal->isNegative() ? $this->settings->negativeMonths : $this->settings->positiveMonths;

        return $event->occurred_at->gt(now()->subMonths($months));
    }

    public function weightOf(ReputationEvent $event): int
    {
        return $event->signal->hasCustomWeight() && $event->weight !== null
            ? $event->weight
            : $this->settings->weightOf($event->signal);
    }

    /**
     * @param  Collection<int, ReputationEvent>  $events
     */
    private function evaluate(User $user, Collection $events, ?ReputationPin $pin): ReputationStanding
    {
        $counted = $events
            ->filter(fn (ReputationEvent $event): bool => $this->isLive($event))
            ->groupBy(fn (ReputationEvent $event): string => $event->signal->value)
            ->flatMap(function (Collection $group): Collection {
                $cap = $group->first()->signal->cap();
                $sorted = $group->sortByDesc(fn (ReputationEvent $event): int => $event->occurred_at->getTimestamp())->values();

                return $cap === null ? $sorted : $sorted->take($cap);
            });

        $score = (int) $counted->sum(fn (ReputationEvent $event): int => $this->weightOf($event));
        $hasConfirmed = $counted->contains(fn (ReputationEvent $event): bool => $event->signal->isConfirmed() && $this->weightOf($event) > 0);
        $hasStaffNegative = $counted->contains(fn (ReputationEvent $event): bool => $event->signal->isStaffDecided());
        $hasInPerson = $counted->contains(fn (ReputationEvent $event): bool => $event->signal === ReputationSignal::InPerson);
        $oldEnough = $user->created_at !== null && $user->created_at->lte(now()->subDays($this->settings->silverMinAccountDays));

        $computed = match (true) {
            $score <= $this->settings->restrictedScore && $hasStaffNegative => ReputationLevel::Restricted,
            $score >= $this->settings->silverScore && $hasConfirmed && $oldEnough && ! $hasStaffNegative => $hasInPerson ? ReputationLevel::Gold : ReputationLevel::Silver,
            $score >= $this->settings->bronzeScore => ReputationLevel::Bronze,
            default => ReputationLevel::Neutral,
        };

        return new ReputationStanding(
            level: $pin === null ? $computed : $pin->level,
            computedLevel: $computed,
            score: $score,
            hasConfirmedSignal: $hasConfirmed,
            hasStaffNegative: $hasStaffNegative,
            hasInPerson: $hasInPerson,
            isOldEnoughForSilver: $oldEnough,
            pin: $pin,
            countedEventIds: $counted->pluck('id')->map(fn ($id): int => (int) $id)->values()->all(),
        );
    }
}
