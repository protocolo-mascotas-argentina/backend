<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AppReportReason;
use App\Http\Controllers\Controller;
use App\Models\FormSubmission;
use App\Services\MobileApp\AppSightingReview;
use App\Utils\Enums\SightseeingVisibility;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Enum;

class QuickSightseeingVisibilityController extends Controller
{
    public function update(Request $request, FormSubmission $formSubmission, AppSightingReview $review): RedirectResponse
    {
        $this->authorize('manage posts');

        if ($formSubmission->type !== 'QS') {
            abort(404);
        }

        $validated = $request->validate([
            'visibility' => ['required', new Enum(SightseeingVisibility::class)],
        ]);

        $quickSightseeing = $formSubmission->quickSightseeing;

        if (! $quickSightseeing) {
            abort(404);
        }

        $oldVisibility = $quickSightseeing->visibility;
        $newVisibility = SightseeingVisibility::from($validated['visibility']);

        // Hiding an account's app sighting from everyone but staff is
        // rejecting it: its account goes back through the window for a while.
        if ($quickSightseeing->user_id !== null && $quickSightseeing->review_status !== null
            && $newVisibility === SightseeingVisibility::Admin
            && $review->reject($quickSightseeing, $request->user(), AppReportReason::Other, afterwards: true)) {
            return redirect()->route('admin.quick-sightings.show', $formSubmission)
                ->with('status', 'Avistaje ocultado: los próximos de esa cuenta pasan por la revisión.');
        }

        // Showing a pending app sighting beyond staff is approving it, so the
        // window's sweep doesn't change the visibility later.
        if ($quickSightseeing->isPendingReview() && $newVisibility !== SightseeingVisibility::Admin) {
            $review->approve($quickSightseeing, $request->user(), $newVisibility);

            return redirect()->route('admin.quick-sightings.show', $formSubmission)
                ->with('status', 'Avistaje aprobado con visibilidad '.$newVisibility->label().'.');
        }

        $quickSightseeing->visibility = $validated['visibility'];
        $quickSightseeing->save();

        activity()
            ->causedBy(auth()->user())
            ->performedOn($formSubmission)
            ->withProperties([
                'old_visibility' => $oldVisibility->value,
                'new_visibility' => $validated['visibility'],
            ])
            ->log("cambió visibilidad de avistamiento rápido {$formSubmission->event_id} de {$oldVisibility->label()} a ".$quickSightseeing->visibility->label());

        return redirect()->route('admin.quick-sightings.show', $formSubmission)
            ->with('status', 'Visibilidad actualizada exitosamente.');
    }
}
