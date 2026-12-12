<?php

namespace App\Http\Controllers;

use App\Enums\QuickSightingFunnelStep;
use App\Models\FormSubmission;
use App\Services\QuickSighting\GuestSightingClaim;
use App\Services\QuickSighting\SightingFunnel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * "Ingresá para buscar a su familia": a guest is sent to log in or sign up and
 * comes back here, by then holding the sighting, on its way to the follow-up.
 */
class QuickSightingClaimController extends Controller
{
    public function __invoke(Request $request, string $token, GuestSightingClaim $claim, SightingFunnel $funnel): RedirectResponse
    {
        $formSubmission = FormSubmission::query()->where('event_id', $token)->where('type', 'QS')->firstOrFail();
        $quickSightseeing = $formSubmission->quickSightseeing;
        $followup = route('submissions.complete', ['token' => $token]);

        if ($quickSightseeing === null) {
            return redirect($followup);
        }

        if ($request->user() === null) {
            if ($claim->isClaimableFrom($request, $quickSightseeing)) {
                $funnel->record($quickSightseeing, QuickSightingFunnelStep::AccountAsked);
            }

            return redirect()->guest(route('login'));
        }

        if ($claim->isClaimableFrom($request, $quickSightseeing)) {
            $claim->claim($request, $request->user());
        }

        return redirect($followup);
    }
}
