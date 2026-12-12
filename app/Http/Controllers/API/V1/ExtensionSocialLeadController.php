<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Requests\API\V1\StoreSocialLeadRequest;
use App\Services\SocialLeads\SocialLeadRefused;
use App\Services\SocialLeads\SocialLeads;
use Illuminate\Http\JsonResponse;

/**
 * "Vale la pena revisar": the extension attaches the social post being looked
 * at to a case that came up in the person's searches ({@see SocialLeads}).
 */
class ExtensionSocialLeadController extends ExtensionApiController
{
    public function store(StoreSocialLeadRequest $request, SocialLeads $leads): JsonResponse
    {
        $user = $this->searcher($request);
        $this->ensureVerified($user);

        $pet = $request->pet();
        if ($pet === null) {
            return response()->json(['message' => 'No encontramos esa publicación de Misión Mascota.'], 404);
        }

        try {
            $lead = $leads->attach($user, $pet, $request->validated('url'), $request->certainty(), $request->quickSearch(), $request->photoLookup());
        } catch (SocialLeadRefused $refused) {
            return response()->json(['message' => $refused->getMessage(), 'reason' => $refused->reason], $refused->reason === SocialLeadRefused::DAILY_CAP ? 429 : 422);
        }

        return response()->json([
            'id' => $lead->getKey(),
            'reference' => $pet->reference(),
            'created' => $lead->wasRecentlyCreated,
            'reports_count' => $lead->reports_count,
            'message' => "Listo: quien publicó {$pet->reference()} la va a ver para revisarla.",
        ], $lead->wasRecentlyCreated ? 201 : 200);
    }
}
