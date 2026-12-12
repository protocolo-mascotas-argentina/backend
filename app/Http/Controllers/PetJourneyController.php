<?php

namespace App\Http\Controllers;

use App\Enums\JourneyStepSource;
use App\Enums\JourneyStepStatus;
use App\Models\JourneyProgress;
use App\Models\JourneyStepState;
use App\Models\Pet;
use App\Services\Journey\BuildJourney;
use App\Services\Journey\JourneyAccess;
use App\Services\Journey\PresentJourney;
use App\Services\Journey\SyncJourneyProgress;
use App\Utils\SEO\SEOManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The journey of a case, seen by the family: the concrete steps to take, in the
 * order and at the pace that helps, and which ones are already behind them.
 *
 * Reachable both by the logged in owner and through the signed link the reminder
 * digest mails, because most cases are posted without an account.
 */
class PetJourneyController extends Controller
{
    public function __construct(
        private JourneyAccess $access,
        private BuildJourney $builder,
        private SyncJourneyProgress $sync,
        private PresentJourney $presenter,
        private SEOManager $seoManager,
    ) {}

    public function show(Request $request, Pet $pet): View
    {
        $progress = $this->builder->handle($pet);

        abort_if($progress === null, 404, 'Este caso todavía no tiene un recorrido.');

        if ($request->hasValidSignature() && $request->query('token') === $progress->token) {
            $this->access->grant($request, $progress);
        }

        abort_unless($this->access->canTrack($request, $progress), 403, 'Este recorrido es privado del caso.');

        $this->sync->handle($progress);

        $petName = $pet->name ?: 'tu mascota';

        $this->seoManager->apply("Recorrido de {$petName} MMN {$pet->id}", $pet->getCasePost()?->getThumbnailURL());

        return view('pets.journey.show', [
            'pet' => $pet,
            'progress' => $progress,
            'journey' => $this->presenter->handle($progress->fresh(['states.step'])->setRelation('pet', $pet)),
        ]);
    }

    public function updateStatus(Request $request, Pet $pet, JourneyStepState $state): RedirectResponse|JsonResponse
    {
        $progress = $state->progress;

        abort_if($progress === null || $progress->pet_id !== $pet->id, 404);
        abort_unless($this->access->canTrack($request, $progress), 403, 'Este recorrido es privado del caso.');

        $validated = $request->validate([
            'status' => ['required', 'string', 'in:done,pending,skipped,snoozed'],
        ]);

        $state->update($this->attributesFor($validated['status'], $request));

        if ($request->expectsJson()) {
            return response()->json($this->stepResponse($pet, $progress->refresh(), $state->refresh()));
        }

        return redirect()
            ->to(route('pet.journey.show', $pet).'#paso-'.$state->id)
            ->with('status', 'Actualizamos tu recorrido.');
    }

    /**
     * What the page needs to redraw one step and the progress around it without
     * reloading: the step's own new state, and the recomputed journey summary.
     *
     * @return array<string, mixed>
     */
    private function stepResponse(Pet $pet, JourneyProgress $progress, JourneyStepState $state): array
    {
        $progress->load(['states.step'])->setRelation('pet', $pet);

        $journey = $this->presenter->handle($progress);

        return [
            'message' => 'Actualizamos tu recorrido.',
            'step' => $this->presenter->presentStep($progress, $state->load('step')),
            'percent' => $journey['percent'],
            'done' => $journey['done'],
            'total' => $journey['total'],
            'next_step_id' => $journey['nextStep']['id'] ?? null,
            'next_step_title' => $journey['nextStep']['title'] ?? null,
            'next_step_body' => $journey['nextStep']['body'] ?? null,
            'next_step_cta_url' => $journey['nextStep']['ctaUrl'] ?? null,
            'next_step_cta_label' => $journey['nextStep']['ctaLabel'] ?? null,
            'phase_label' => $journey['currentPhase']?->label(),
            'phase_tagline' => $journey['currentPhase']?->tagline(),
            'phase_accent' => $journey['currentPhase']?->accent(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function attributesFor(string $status, Request $request): array
    {
        return match ($status) {
            'done' => [
                'status' => JourneyStepStatus::Done,
                'source' => JourneyStepSource::Manual,
                'completed_at' => now(),
                'completed_by' => $request->user()?->id,
                'snoozed_until' => null,
            ],
            'skipped' => [
                'status' => JourneyStepStatus::Skipped,
                'source' => JourneyStepSource::Manual,
                'completed_at' => null,
                'snoozed_until' => null,
            ],
            'snoozed' => [
                'status' => JourneyStepStatus::Snoozed,
                'source' => JourneyStepSource::Manual,
                'completed_at' => null,
                'snoozed_until' => now()->addDays((int) config('journey.snooze_days', 7)),
            ],
            default => [
                'status' => JourneyStepStatus::Pending,
                'source' => JourneyStepSource::Manual,
                'completed_at' => null,
                'completed_by' => null,
                'snoozed_until' => null,
            ],
        };
    }
}
