<?php

namespace App\Services\Reputation;

use App\Enums\ReputationAction;
use App\Enums\ReputationLevel;
use App\Models\User;

/**
 * What reputation opens and closes. A restricted account loses every action
 * in ReputationAction; a confirmed collaborator (silver or gold) gets calco
 * requests approved without waiting for review. Reads the cached level, so
 * it is cheap to ask on every request.
 */
class ReputationGate
{
    public const BLOCKED_MESSAGE = 'Tu cuenta tiene restricciones por ahora. En "Mi confianza" podés ver por qué y pedir una revisión.';

    public function allows(?User $user, ReputationAction $action): bool
    {
        return ! $this->isRestricted($user);
    }

    public function denies(?User $user, ReputationAction $action): bool
    {
        return ! $this->allows($user, $action);
    }

    public function isRestricted(?User $user): bool
    {
        return $user?->reputation_level === ReputationLevel::Restricted;
    }

    public function autoApprovesCalcos(User $user): bool
    {
        return in_array($user->reputation_level, [ReputationLevel::Silver, ReputationLevel::Gold], true);
    }
}
