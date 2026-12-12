<?php

namespace App\Services\Reputation;

use App\Enums\ReputationLevel;
use App\Models\ReputationPin;

/**
 * Where an account stands right now and why: the level the ledger gives, the
 * level a staff pin forces (if any), and the facts behind them. The score is
 * for staff eyes only.
 */
final readonly class ReputationStanding
{
    /**
     * @param  array<int, int>  $countedEventIds  events inside their window and under their signal's cap
     */
    public function __construct(
        public ReputationLevel $level,
        public ReputationLevel $computedLevel,
        public int $score,
        public bool $hasConfirmedSignal,
        public bool $hasStaffNegative,
        public bool $hasInPerson,
        public bool $isOldEnoughForSilver,
        public ?ReputationPin $pin,
        public array $countedEventIds,
    ) {}

    public function isPinned(): bool
    {
        return $this->pin !== null;
    }
}
