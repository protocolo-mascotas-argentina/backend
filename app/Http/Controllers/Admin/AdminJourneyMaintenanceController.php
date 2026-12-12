<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JourneyProgress;
use App\Models\Pet;
use App\Services\Journey\BuildJourney;
use App\Services\Journey\DestroyJourney;
use App\Services\Journey\RebuildJourney;
use App\Services\Journey\SyncJourneyProgress;
use Illuminate\Http\JsonResponse;

/**
 * Structural maintenance of a case's journey, for the team: create the arc of a
 * case that has none, lay it out again when it is wrong, or remove it.
 *
 * Deliberately separate from {@see AdminJourneysController}, which stays read
 * only: nothing here marks a step done on behalf of a family. These are the
 * repairs a moderator makes when the arc itself does not match the case.
 *
 * Answers JSON: the panel and the case page both call it from a confirmation
 * dialog rather than a form post.
 */
class AdminJourneyMaintenanceController extends Controller
{
    public function __construct(
        private BuildJourney $builder,
        private RebuildJourney $rebuilder,
        private DestroyJourney $destroyer,
        private SyncJourneyProgress $sync,
    ) {}

    public function store(Pet $pet): JsonResponse
    {
        $this->authorize('manage posts');

        if ($pet->journeyProgress()->exists()) {
            return $this->failure('Este caso ya tiene un recorrido. Usá "Reconstruir" si querés rehacerlo.', 409);
        }

        $progress = $this->builder->handle($pet);

        if ($progress === null) {
            return $this->noArc();
        }

        $this->sync->handle($progress);

        return $this->success('Recorrido creado', $progress);
    }

    public function rebuild(Pet $pet): JsonResponse
    {
        $this->authorize('manage posts');

        $progress = $this->rebuilder->handle($pet);

        if ($progress === null) {
            return $this->noArc();
        }

        return $this->success('Recorrido reconstruido', $progress);
    }

    public function destroy(Pet $pet): JsonResponse
    {
        $this->authorize('manage posts');

        if (! $this->destroyer->handle($pet)) {
            return $this->failure('Este caso no tiene un recorrido para eliminar.', 404);
        }

        return response()->json([
            'status' => 'success',
            'msg' => "Se eliminó el recorrido del caso MMN {$pet->id}.",
        ]);
    }

    /**
     * A sighting has no arc of its own: whoever saw a pet is not the one
     * searching for it, so there is nothing to build.
     */
    private function noArc(): JsonResponse
    {
        return $this->failure('Este caso no lleva recorrido: solo los avisos de perdidos y encontrados tienen uno.', 422);
    }

    private function success(string $title, JourneyProgress $progress): JsonResponse
    {
        $steps = $progress->states->count();
        $done = $progress->doneCount();

        return response()->json([
            'status' => 'success',
            'msg' => "{$title}: {$steps} pasos, {$done} ya cumplidos según lo que ve la plataforma.",
            'steps' => $steps,
            'done' => $done,
        ]);
    }

    private function failure(string $message, int $status): JsonResponse
    {
        return response()->json([
            'status' => 'error',
            'msg' => $message,
        ], $status);
    }
}
