<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateGatheringCaseStatusRequest;
use App\Models\FoundPet;
use App\Models\Gathering;
use App\Models\LostPet;
use App\Services\Gatherings\GatheringCaseAssignments;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Shared answers for assigning gatherings to lost and found cases. The
 * subclasses only bind the post from the route.
 */
abstract class GatheringCaseController extends Controller
{
    public function __construct(protected GatheringCaseAssignments $assignments)
    {
        $this->middleware('auth');
        $this->middleware('verified');
    }

    protected function attachCase(Request $request, Gathering $gathering, LostPet|FoundPet $post): RedirectResponse|JsonResponse
    {
        $this->ensureCanManage($gathering, $post);

        if ($this->assignments->isActivelyAssigned($gathering, $post)) {
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Esta agrupación ya está asignada a este caso.',
                ], 422);
            }

            return back()->with('error', 'Esta agrupación ya está asignada a este caso.');
        }

        $this->assignments->follow($gathering, $post, $request->user(), $request->input('notes'));

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Agrupación asignada exitosamente al caso.',
            ]);
        }

        return back()->with('success', 'Agrupación asignada exitosamente al caso.');
    }

    protected function detachCase(Request $request, Gathering $gathering, LostPet|FoundPet $post): RedirectResponse|JsonResponse
    {
        $this->ensureCanManage($gathering, $post);

        $this->assignments->unassign($gathering, $post);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Agrupación removida del caso exitosamente.',
            ]);
        }

        return back()->with('success', 'Agrupación removida del caso exitosamente.');
    }

    protected function updateCaseStatus(UpdateGatheringCaseStatusRequest $request, Gathering $gathering, LostPet|FoundPet $post): RedirectResponse
    {
        $this->assignments->updateStatus($gathering, $post, $request->validated('status'), $request->validated('notes'));

        return back()->with('success', 'Estado del caso actualizado exitosamente.');
    }

    private function ensureCanManage(Gathering $gathering, LostPet|FoundPet $post): void
    {
        if (! $this->assignments->canManage(auth()->user(), $gathering, $post)) {
            abort(403, 'No tenés autorización para realizar esta acción.');
        }
    }
}
