<?php

namespace App\Services\Journey;

use App\Enums\JourneyStepSource;
use App\Enums\JourneyStepStatus;
use App\Models\JourneyProgress;
use App\Models\JourneyStepState;

/**
 * Ticks off the steps the platform can see were already done. Nobody should be
 * asked to print a poster they printed yesterday.
 *
 * Only pending steps are touched, and only in one direction: a step never goes
 * back to pending, and a step the family skipped by hand stays skipped.
 */
class SyncJourneyProgress
{
    public function __construct(private JourneyStepHandlers $handlers) {}

    /**
     * @return int Number of steps completed by this pass.
     */
    public function handle(JourneyProgress $progress): int
    {
        $progress->loadMissing(['states.step', 'pet']);

        $completed = 0;

        foreach ($progress->states as $state) {
            if ($this->complete($progress, $state)) {
                $completed++;
            }
        }

        return $completed;
    }

    private function complete(JourneyProgress $progress, JourneyStepState $state): bool
    {
        if (! $state->isOpen() || $state->step === null) {
            return false;
        }

        $handler = $this->handlers->for($state->step);

        if ($handler === null || ! $handler->isSatisfied($progress, $state->step)) {
            return false;
        }

        $state->update([
            'status' => JourneyStepStatus::Done,
            'source' => JourneyStepSource::Auto,
            'completed_at' => now(),
        ]);

        return true;
    }
}
