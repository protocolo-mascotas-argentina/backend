<?php

namespace App\Services\MatchCase;

use App\Models\MatchCaseParticipant;
use App\Models\User;

/**
 * Who is looking at a case: one of the two families, a moderator, or nobody.
 */
class MatchCaseActor
{
    public function __construct(
        public readonly ?MatchCaseParticipant $participant = null,
        public readonly ?User $user = null,
        public readonly bool $isModerator = false,
        public readonly bool $viaToken = false,
    ) {}

    public function isParticipant(): bool
    {
        return $this->participant instanceof MatchCaseParticipant;
    }

    public function canView(): bool
    {
        return $this->isParticipant() || $this->isModerator;
    }

    /**
     * Moderators act on behalf of a family, so they need a target participant
     * before they can decide anything.
     */
    public function canAct(): bool
    {
        return $this->canView();
    }
}
