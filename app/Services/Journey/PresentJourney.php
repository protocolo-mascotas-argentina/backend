<?php

namespace App\Services\Journey;

use App\Enums\JourneyPhase;
use App\Enums\JourneyStepSource;
use App\Enums\JourneyStepStatus;
use App\Models\JourneyProgress;
use App\Models\JourneyStep;
use App\Models\JourneyStepState;
use App\Services\Journey\Handlers\WatchVideoStep;
use Illuminate\Support\Collection;

/**
 * Shapes a journey for display: steps grouped into the phases of the arc, each
 * with the link its handler resolves, so the view stays free of lookups.
 */
class PresentJourney
{
    public function __construct(private JourneyStepHandlers $handlers) {}

    /**
     * @return array{
     *     percent: int,
     *     done: int,
     *     total: int,
     *     currentPhase: ?JourneyPhase,
     *     nextStep: ?array<string, mixed>,
     *     phases: array<int, array{phase: JourneyPhase, steps: array<int, array<string, mixed>>}>
     * }
     */
    public function handle(JourneyProgress $progress): array
    {
        $progress->loadMissing(['states.step', 'pet']);

        $states = $progress->states
            ->filter(fn (JourneyStepState $state): bool => $state->step !== null && $state->step->is_active)
            ->sortBy(fn (JourneyStepState $state): string => sprintf('%05d-%05d', $state->step->day_offset, $state->step->position));

        $phases = [];

        foreach (JourneyPhase::cases() as $phase) {
            $steps = $states
                ->filter(fn (JourneyStepState $state): bool => $state->step->phase === $phase)
                ->map(fn (JourneyStepState $state): array => $this->presentStep($progress, $state))
                ->values()
                ->all();

            if ($steps !== []) {
                $phases[] = ['phase' => $phase, 'steps' => $steps];
            }
        }

        $nextState = $this->nextState($states);

        return [
            'percent' => $progress->completionPercent(),
            'done' => $progress->doneCount(),
            'total' => $progress->relevantCount(),
            'currentPhase' => $nextState?->step->phase,
            'nextStep' => $nextState === null ? null : $this->presentStep($progress, $nextState),
            'phases' => $phases,
        ];
    }

    /**
     * What to put in front of the person right now: the first step that is both
     * pending and already due. When everything due is done, the earliest step
     * still ahead keeps the card from going blank.
     *
     * @param  Collection<int, JourneyStepState>  $states
     */
    private function nextState(Collection $states): ?JourneyStepState
    {
        $pending = $states->filter(fn (JourneyStepState $state): bool => $state->status === JourneyStepStatus::Pending);

        return $pending->first(fn (JourneyStepState $state): bool => $state->due_at === null || $state->due_at->isPast())
            ?? $pending->first();
    }

    /**
     * @return array<string, mixed>
     */
    public function presentStep(JourneyProgress $progress, JourneyStepState $state): array
    {
        $step = $state->step;
        $handler = $this->handlers->for($step);

        return [
            'id' => $state->id,
            'title' => $step->title,
            'body' => $step->body,
            'ctaLabel' => $step->cta_label,
            'ctaUrl' => $handler?->ctaUrl($progress, $step),
            'video' => $this->video($handler, $step),
            'status' => $state->status,
            'phase' => $step->phase,
            'dayOffset' => $step->day_offset,
            'dueAt' => $state->due_at,
            'isDue' => $state->due_at !== null && $state->due_at->isPast(),
            'isDone' => $state->isDone(),
            'isSnoozed' => $state->isSnoozed(),
            'statusLabel' => $state->status->label(),
            'dueLabel' => $this->dueLabel($state),
            'wasAutoDetected' => $state->isDone() && $state->source === JourneyStepSource::Auto,
        ];
    }

    /**
     * A step that carries a video hands the view everything it needs to embed a
     * player, and the email everything it needs to show a still.
     *
     * @return array{embedUrl: string, watchUrl: string, thumbnailUrl: string}|null
     */
    private function video(?object $handler, JourneyStep $step): ?array
    {
        if (! $handler instanceof WatchVideoStep) {
            return null;
        }

        $video = $handler->video($step);

        return $video === null ? null : [
            'embedUrl' => $video->embedUrl(),
            'watchUrl' => $video->watchUrl(),
            'thumbnailUrl' => $video->thumbnailUrl(),
        ];
    }

    /**
     * When a step becomes relevant, phrased for someone in the middle of a
     * search rather than as a raw date.
     */
    private function dueLabel(JourneyStepState $state): ?string
    {
        if ($state->due_at === null || $state->due_at->isPast()) {
            return null;
        }

        $days = (int) ceil(now()->diffInDays($state->due_at, absolute: true));

        return $days <= 1 ? 'Desde mañana' : "En {$days} días";
    }
}
