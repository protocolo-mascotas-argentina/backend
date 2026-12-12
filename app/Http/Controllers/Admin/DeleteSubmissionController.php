<?php

namespace App\Http\Controllers\Admin;

use App\Actions\PurgeFormSubmission;
use App\Http\Controllers\Controller;
use App\Models\FormSubmission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DeleteSubmissionController extends Controller
{
    public function show(FormSubmission $formSubmission)
    {
        $this->authorize('delete form submissions');

        return view('submissions.delete.form', ['formSubmission' => $formSubmission]);
    }

    public function destroy(FormSubmission $formSubmission, Request $request)
    {
        $this->authorize('delete form submissions');

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        activity()
            ->causedBy(auth()->user())
            ->performedOn($formSubmission)
            ->withProperties([
                'reason' => $validated['reason'],
                'token' => $formSubmission->event_id,
            ])
            ->log("eliminó formulario {$formSubmission->event_id} con motivo '{$validated['reason']}'");

        $formSubmission->delete();

        return redirect()->route('admin.submissions.index')->with('status', 'Formulario eliminado.');
    }

    /**
     * Wipe the submission and the post it created. Root only — the ordinary
     * delete above hides the submission and leaves the published post alone.
     */
    public function purge(FormSubmission $formSubmission, Request $request, PurgeFormSubmission $purgeFormSubmission): RedirectResponse
    {
        $this->authorize('delete form submissions');

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        $summary = $purgeFormSubmission->execute($formSubmission);

        activity()
            ->causedBy(auth()->user())
            ->withProperties([
                'reason' => $validated['reason'],
                'token' => $summary['event_id'],
                'purged' => $summary,
            ])
            ->log("purgó formulario {$summary['event_id']} y su publicación con motivo '{$validated['reason']}'");

        return redirect()
            ->route('admin.submissions.index')
            ->with('status', "Formulario {$summary['event_id']} y su publicación fueron eliminados definitivamente.");
    }
}
