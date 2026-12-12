<?php

namespace App\Services\Journey;

use App\Models\JourneyProgress;
use App\Models\JourneyStepState;
use App\Utils\Enums\PostStatus;
use Illuminate\Support\Collection;

/**
 * The steps a case owes right now: due by date, still open, not snoozed, and
 * belonging to a case that is still being searched. A closed case owes nothing —
 * a family that found their pet must never be nudged to keep looking.
 */
class DueJourneySteps
{
    /**
     * @return Collection<int, JourneyStepState>
     */
    public function handle(JourneyProgress $progress, ?int $limit = null): Collection
    {
        if (! $this->isSearchable($progress)) {
            return collect();
        }

        $limit ??= (int) config('journey.email.max_steps_per_email', 2);

        return JourneyStepState::query()
            ->with('step')
            ->where('journey_progress_id', $progress->id)
            ->due()
            ->join('journey_steps', 'journey_steps.id', '=', 'journey_step_states.journey_step_id')
            ->where('journey_steps.is_active', true)
            ->orderBy('journey_steps.day_offset')
            ->orderBy('journey_steps.position')
            ->select('journey_step_states.*')
            ->limit(max(1, $limit))
            ->get();
    }

    private function isSearchable(JourneyProgress $progress): bool
    {
        $post = $progress->pet?->getCasePost();

        return $post !== null && $post->status === PostStatus::ACTIVE->value;
    }
}
