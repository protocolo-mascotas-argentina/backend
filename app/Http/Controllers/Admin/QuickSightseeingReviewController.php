<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AppReportReason;
use App\Http\Controllers\Controller;
use App\Models\FormSubmission;
use App\Models\QuickSightseeing;
use App\Services\MobileApp\AppSightingReview;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Enum;

/**
 * Approve or reject a sighting from the phone app that waits in the review window.
 */
class QuickSightseeingReviewController extends Controller
{
    public function approve(FormSubmission $formSubmission, AppSightingReview $review): RedirectResponse
    {
        $this->authorize('manage posts');

        $sighting = $this->sightingOf($formSubmission);

        return $this->back($formSubmission, $review->approve($sighting, auth()->user()), 'Avistaje aprobado: ya lo ven los usuarios registrados.');
    }

    public function reject(Request $request, FormSubmission $formSubmission, AppSightingReview $review): RedirectResponse
    {
        $this->authorize('manage posts');

        $validated = $request->validate([
            'reason' => ['required', new Enum(AppReportReason::class)],
        ]);

        $sighting = $this->sightingOf($formSubmission);

        return $this->back($formSubmission, $review->reject($sighting, $request->user(), AppReportReason::from($validated['reason'])), 'Avistaje rechazado: solo lo ve el equipo.');
    }

    private function sightingOf(FormSubmission $formSubmission): QuickSightseeing
    {
        abort_if($formSubmission->type !== 'QS', 404);

        $sighting = $formSubmission->quickSightseeing;

        abort_if($sighting === null || $sighting->review_status === null, 404);

        return $sighting;
    }

    private function back(FormSubmission $formSubmission, bool $done, string $message): RedirectResponse
    {
        $redirect = redirect()->route('admin.quick-sightings.show', $formSubmission);

        return $done
            ? $redirect->with('status', $message)
            : $redirect->with('error', 'Este avistaje ya estaba revisado.');
    }
}
