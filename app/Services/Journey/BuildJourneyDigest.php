<?php

namespace App\Services\Journey;

use App\Models\FoundPet;
use App\Models\JourneyStepState;
use App\Models\LostPet;
use App\Models\Pet;

/**
 * The journey half of the pet search reminder digest: the next steps a case
 * owes, ready to render, plus the signed link that lets the family tick them
 * off without an account.
 *
 * The journey deliberately rides the existing reminder rather than opening its
 * own mail stream — one more envelope a week is what makes people stop reading.
 */
class BuildJourneyDigest
{
    public function __construct(
        private BuildJourney $builder,
        private SyncJourneyProgress $sync,
        private DueJourneySteps $dueSteps,
        private PresentJourney $presenter,
    ) {}

    /**
     * @return array{steps: array<int, array<string, mixed>>, url: string, done: int, total: int}|null
     */
    public function forPost(LostPet|FoundPet $post): ?array
    {
        $pet = $post->petable;

        return $pet instanceof Pet ? $this->forPet($pet) : null;
    }

    /**
     * @return array{steps: array<int, array<string, mixed>>, url: string, done: int, total: int}|null
     */
    public function forPet(Pet $pet): ?array
    {
        $progress = $this->builder->handle($pet);

        if ($progress === null) {
            return null;
        }

        $this->sync->handle($progress);

        $due = $this->dueSteps->handle($progress);

        if ($due->isEmpty()) {
            return null;
        }

        return [
            'steps' => $due
                ->map(fn (JourneyStepState $state): array => $this->presenter->presentStep($progress, $state))
                ->all(),
            'url' => $progress->signedUrl(),
            'done' => $progress->doneCount(),
            'total' => $progress->relevantCount(),
        ];
    }

    /**
     * Records that these steps went out, so a later pass can tell a step the
     * family has already been asked about from one they have never seen.
     *
     * @param  array<int, array<string, mixed>>  $steps
     */
    public function markEmailed(array $steps): void
    {
        $ids = array_values(array_filter(array_column($steps, 'id')));

        if ($ids === []) {
            return;
        }

        JourneyStepState::whereIn('id', $ids)->update(['emailed_at' => now()]);
    }
}
