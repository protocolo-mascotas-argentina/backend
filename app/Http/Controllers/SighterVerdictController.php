<?php

namespace App\Http\Controllers;

use App\Enums\SighterAnswer;
use App\Enums\SighterStillThere;
use App\Http\Requests\StoreSighterVerdictRequest;
use App\Models\FormSubmission;
use App\Models\PetSightseeing;
use App\Services\QuickSighting\SighterVerdicts;
use Illuminate\Http\JsonResponse;

/**
 * "¡Es este!" / "No es" from the sighter's follow-up page.
 */
class SighterVerdictController extends Controller
{
    public function store(StoreSighterVerdictRequest $request, string $token, PetSightseeing $petSightseeing, SighterVerdicts $verdicts): JsonResponse
    {
        $quickSightseeing = FormSubmission::query()
            ->where('event_id', $token)
            ->where('type', 'QS')
            ->firstOrFail()
            ->quickSightseeing;

        abort_if($quickSightseeing === null || ! $verdicts->canAnswer($request->user(), $quickSightseeing, $petSightseeing), 403);

        $verdict = $verdicts->record(
            $request->user(),
            $quickSightseeing,
            $petSightseeing,
            SighterAnswer::from($request->validated('answer')),
            $request->boolean('shares_contact'),
            $request->validated('phone'),
            $request->filled('still_there') ? SighterStillThere::from($request->validated('still_there')) : null,
            $request->has('can_hold') && $request->input('can_hold') !== null ? $request->boolean('can_hold') : null,
        );

        return response()->json([
            'answer' => $verdict->answer->value,
            'shares_contact' => $verdict->shares_contact,
            'alerted' => $verdict->alerted_at !== null,
        ]);
    }
}
