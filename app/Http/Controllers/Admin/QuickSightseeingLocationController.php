<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateQuickSightseeingLocationRequest;
use App\Models\FormSubmission;
use Illuminate\Http\RedirectResponse;

class QuickSightseeingLocationController extends Controller
{
    /**
     * Correct the manual location of a quick sighting before (re)processing it.
     * The original form payload is left untouched; only the QuickSightseeing
     * record that the processor reads from is changed.
     */
    public function update(UpdateQuickSightseeingLocationRequest $request, FormSubmission $formSubmission): RedirectResponse
    {
        if ($formSubmission->type !== 'QS') {
            abort(404);
        }

        $quickSightseeing = $formSubmission->quickSightseeing;

        if (! $quickSightseeing) {
            abort(404);
        }

        if ($quickSightseeing->isLinked()) {
            return redirect()->back()->with('error', 'Este avistamiento rápido ya fue procesado; la ubicación se edita desde la publicación.');
        }

        $oldLocation = $quickSightseeing->manual_location;

        $quickSightseeing->manual_location = $request->validated('manual_location') ?: null;
        $quickSightseeing->save();

        activity()
            ->causedBy($request->user())
            ->performedOn($quickSightseeing)
            ->withProperties([
                'old_manual_location' => $oldLocation,
                'new_manual_location' => $quickSightseeing->manual_location,
            ])
            ->log("corrigió la ubicación manual del avistamiento rápido {$formSubmission->event_id}");

        return redirect()->route('admin.quick-sightings.show', $formSubmission)
            ->with('status', 'Ubicación actualizada. Ya podés volver a procesar el avistamiento.');
    }
}
