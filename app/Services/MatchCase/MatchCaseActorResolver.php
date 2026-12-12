<?php

namespace App\Services\MatchCase;

use App\Models\MatchCase;
use App\Models\MatchCaseParticipant;
use App\Models\User;

/**
 * Resolves who is acting on a case.
 *
 * The session always wins over the token: a forwarded email must never let one
 * family answer as the other. Tokens only work while the case is open and the
 * link has not been revoked.
 */
class MatchCaseActorResolver
{
    public function resolve(MatchCase $matchCase, ?User $user, ?string $token = null): MatchCaseActor
    {
        $matchCase->loadMissing('participants');

        if ($user instanceof User) {
            $participant = $matchCase->participantForUser($user);

            if ($participant instanceof MatchCaseParticipant) {
                $participant->forceFill(['last_seen_at' => now()])->save();

                return new MatchCaseActor($participant, $user, $user->can('manage posts'));
            }

            if ($user->can('manage posts')) {
                return new MatchCaseActor(null, $user, true);
            }
        }

        if ($token === null || ! $matchCase->isOpen()) {
            return new MatchCaseActor(null, $user);
        }

        $participant = $matchCase->participants
            ->first(fn (MatchCaseParticipant $candidate): bool => hash_equals($candidate->token, $token) && $candidate->hasUsableToken());

        if (! $participant instanceof MatchCaseParticipant) {
            return new MatchCaseActor(null, $user);
        }

        $participant->forceFill(['last_seen_at' => now()])->save();

        return new MatchCaseActor($participant, $user, false, true);
    }
}
