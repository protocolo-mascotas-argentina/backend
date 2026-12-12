<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FormSubmission;
use App\Models\PetSightseeing;
use App\Services\QuickSighting\SightingReunionCredit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * "Este avistaje llevó al reencuentro": staff thank the sighter.
 */
class QuickSightseeingReunionController extends Controller
{
    public function store(Request $request, FormSubmission $formSubmission, PetSightseeing $petSightseeing, SightingReunionCredit $reunion): RedirectResponse
    {
        $this->authorize('manage posts');

        $quickSightseeing = $formSubmission->quickSightseeing;

        abort_if($formSubmission->type !== 'QS' || $quickSightseeing === null, 404);

        $confirmed = $reunion->confirm($quickSightseeing, $petSightseeing, $request->user());

        return redirect()
            ->route('admin.quick-sightings.show', $formSubmission)
            ->with($confirmed ? 'success' : 'error', $confirmed
                ? 'Listo: el avistaje quedó en el reencuentro y le avisamos a quien lo reportó.'
                : 'No se pudo confirmar: el avistaje ya estaba en un reencuentro o esa mascota no figura reencontrada.');
    }
}
