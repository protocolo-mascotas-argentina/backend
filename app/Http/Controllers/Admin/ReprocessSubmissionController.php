<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessFormSubmissionJob;
use App\Models\FormSubmission;
use App\Utils\Factories\ProcessFactory;
use Illuminate\Http\RedirectResponse;

/**
 * Re-runs the regular processing pipeline for one submission.
 *
 * The processors fill gaps rather than overwrite: an already published post
 * keeps its Pet, Contact and Location, so a reprocess completes what is missing
 * but does not push payload corrections onto live records.
 */
class ReprocessSubmissionController extends Controller
{
    public function __invoke(FormSubmission $formSubmission): RedirectResponse
    {
        $this->authorize('system');

        if (ProcessFactory::make($formSubmission->type) === null) {
            return redirect()->back()->with('error', "El tipo {$formSubmission->typeLabel()} no tiene un procesador asociado.");
        }

        ProcessFormSubmissionJob::dispatch($formSubmission);

        activity()
            ->causedBy(auth()->user())
            ->performedOn($formSubmission)
            ->withProperties(['token' => $formSubmission->event_id])
            ->log("disparó el reprocesamiento del formulario {$formSubmission->event_id}");

        return redirect()->back()->with('status', 'El formulario se está procesando. Refrescá en unos segundos para ver el resultado.');
    }
}
