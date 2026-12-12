<?php

namespace App\Services\MatchCase;

use App\Models\MatchCase;
use App\Models\MatchCaseEvent;
use App\Models\MatchCaseParticipant;
use App\Models\User;
use App\Utils\Enums\MatchCaseEventType;

/**
 * Writes the case timeline. Kept apart from the flow so every state change has
 * exactly one place that decides what the families get to read afterwards.
 */
class MatchCaseRecorder
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function record(
        MatchCase $matchCase,
        MatchCaseEventType $type,
        ?User $actor = null,
        ?MatchCaseParticipant $participant = null,
        array $payload = [],
    ): MatchCaseEvent {
        return $matchCase->events()->create([
            'type' => $type,
            'actor_user_id' => $actor?->id,
            'participant_id' => $participant?->id,
            'payload' => $payload === [] ? null : $payload,
        ]);
    }
}
