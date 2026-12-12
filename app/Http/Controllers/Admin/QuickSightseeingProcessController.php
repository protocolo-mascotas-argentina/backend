<?php

namespace App\Http\Controllers\Admin;

use App\Enums\SightingReview;
use App\Http\Controllers\Controller;
use App\Jobs\ProcessQuickSightseeingJob;
use App\Models\FormSubmission;
use App\Models\SeenPet;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;

class QuickSightseeingProcessController extends Controller
{
    public function process(FormSubmission $formSubmission): RedirectResponse
    {
        $this->authorize('system');

        if ($formSubmission->type !== 'QS') {
            abort(404);
        }

        $quickSightseeing = $formSubmission->quickSightseeing;

        if (! $quickSightseeing) {
            return redirect()->back()->with('error', 'No existe un avistamiento rápido generado para este formulario.');
        }

        if ($quickSightseeing->isPendingReview()) {
            return redirect()->back()->with('error', 'Aprobá el avistaje antes de publicarlo: todavía está en revisión.');
        }

        if ($quickSightseeing->review_status === SightingReview::Rejected) {
            return redirect()->back()->with('error', 'Este avistaje fue rechazado: no se publica.');
        }

        if ($quickSightseeing->isLinked() && $quickSightseeing->linked_post_type !== SeenPet::class) {
            return redirect()->back()->with('error', 'Este avistamiento rápido ya está vinculado a otra publicación.');
        }

        if (blank($quickSightseeing->huellar_details)) {
            return redirect()->back()->with('error', 'Se necesitan los datos de Huellar antes de procesar. Consultá Huellar primero.');
        }

        ProcessQuickSightseeingJob::dispatch($quickSightseeing);

        $admin = auth()->user();

        activity()
            ->causedBy($admin)
            ->performedOn($quickSightseeing)
            ->withProperties(['type' => 'info'])
            ->log('Disparó el procesamiento del avistamiento rápido como SeenPet');

        Log::info("Admin #{$admin->id} dispatched ProcessQuickSightseeingJob for QS #{$quickSightseeing->id}");

        return redirect()->back()->with('status', 'El avistamiento rápido se está procesando. Refrescá en unos segundos para ver la publicación creada.');
    }
}
