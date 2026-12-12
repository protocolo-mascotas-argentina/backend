<?php

namespace App\Settings;

use App\Enums\ReputationSignal;
use Spatie\LaravelSettings\Settings;

/**
 * Thresholds and weights behind the reputation ladder. Scores are internal:
 * nobody outside the team ever sees a number.
 */
class ReputationSettings extends Settings
{
    /**
     * Score that earns the bronze paw (Ya colaboró).
     */
    public int $bronzeScore;

    /**
     * Score that, with a confirmed signal and enough account age, earns the
     * silver paw (Colaboración confirmada).
     */
    public int $silverScore;

    /**
     * At or below this score, with at least one negative decided by staff, the
     * account is restricted. Must be negative.
     */
    public int $restrictedScore;

    public int $silverMinAccountDays;

    /**
     * Months a positive signal keeps counting.
     */
    public int $positiveMonths;

    /**
     * Months a negative signal keeps counting, unless staff made it permanent.
     */
    public int $negativeMonths;

    /**
     * Months a "participa activamente" mark lasts before staff must renew it.
     */
    public int $communityActiveMonths;

    /**
     * Distinct people blocking the account within `blockedByDays` that count
     * as a (small) negative signal and open a review.
     */
    public int $blockedByThreshold;

    public int $blockedByDays;

    /**
     * Overrides of the default weight per signal, keyed by signal value.
     *
     * @var array<string, int>
     */
    public array $weights;

    public static function group(): string
    {
        return 'reputation';
    }

    public function weightOf(ReputationSignal $signal): int
    {
        return (int) ($this->weights[$signal->value] ?? $signal->defaultWeight());
    }
}
