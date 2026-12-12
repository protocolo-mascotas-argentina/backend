<?php

namespace App\Services\Journey;

use App\Models\JourneyProgress;
use App\Models\JourneyStepState;
use App\Models\Pet;
use App\Utils\Enums\Species;

/**
 * Throws away what a case did with its steps and lays the arc out again from
 * the current catalog and the current dates of the case.
 *
 * This is the destructive twin of {@see BuildJourney}, which only ever adds
 * what is missing. It exists for the cases where the arc itself is wrong: a
 * post that was filed as lost and turned out to be found, a lost date corrected
 * weeks later, or a catalog rewrite that left old cases walking retired copy.
 *
 * The journey row itself survives so the signed link already mailed to the
 * family keeps working; only its steps are replaced. Whatever the platform can
 * still see was done gets ticked off again on the way out, so the family is not
 * asked to redo a poster it already has.
 */
class RebuildJourney
{
    public function __construct(
        private BuildJourney $builder,
        private SyncJourneyProgress $sync,
        private DestroyJourney $destroyer,
    ) {}

    public function handle(Pet $pet): ?JourneyProgress
    {
        $persona = $this->builder->personaFor($pet);

        if ($persona === null) {
            $this->destroyer->handle($pet);

            return null;
        }

        $progress = JourneyProgress::withTrashed()
            ->where('pet_id', $pet->id)
            ->first();

        if ($progress !== null) {
            JourneyStepState::withTrashed()
                ->where('journey_progress_id', $progress->id)
                ->forceDelete();

            $progress->restore();

            $progress->update([
                'persona' => $persona,
                'species' => Species::tryFrom((string) $pet->species) ?? Species::ANY,
                'anchor_at' => $this->builder->anchorFor($pet),
            ]);

            $pet->setRelation('journeyProgress', $progress);
        }

        $progress = $this->builder->handle($pet);

        if ($progress === null) {
            return null;
        }

        $this->sync->handle($progress);

        return $progress->load(['states.step']);
    }
}
