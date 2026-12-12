<?php

namespace App\Http\Controllers;

use App\Models\FormSubmission;
use App\Services\QuickSighting\GuestSightingClaim;
use App\Services\QuickSighting\SightingFollowup;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class QuickSightingFollowupController extends Controller
{
    public function status(Request $request, string $token, SightingFollowup $followup, GuestSightingClaim $claim): JsonResponse
    {
        $formSubmission = FormSubmission::where('event_id', $token)
            ->where('type', 'QS')
            ->first();

        if (! $formSubmission) {
            return response()->json(['error' => 'not_found'], 404);
        }

        $quickSightseeing = $formSubmission->quickSightseeing;

        if (! $quickSightseeing) {
            return response()->json([
                'stage' => 'processing',
                'phase' => SightingFollowup::PHASE_ANALYZING,
                'matches' => [],
            ]);
        }

        return response()->json($followup->status(
            $quickSightseeing,
            $request->boolean('all'),
            $claim->isClaimableFrom($request, $quickSightseeing),
            $request->user(),
        ));
    }
}
