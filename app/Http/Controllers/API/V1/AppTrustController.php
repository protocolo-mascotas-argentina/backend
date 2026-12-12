<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Services\MobileApp\AppCaseSignature;
use App\Services\MobileApp\AppModerationKey;
use App\Services\MobileApp\AppTrust;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * A phone fetching the site's attestation about its own key, with a request
 * signed by that key (action "attest", no fields), so nobody collects others'.
 */
class AppTrustController extends Controller
{
    public function attestation(Request $request, AppCaseSignature $signature, AppModerationKey $key, AppTrust $trust): JsonResponse
    {
        $data = $request->validate([
            'au' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{43}$/'],
            't' => ['required', 'integer'],
            'sig' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{86}$/'],
        ]);

        if (! $signature->verify('attest', $data['au'], (int) $data['t'], $data['sig'], [])) {
            return response()->json(['message' => 'Firma inválida o vencida.'], 422);
        }

        if (! $key->usable()) {
            return response()->json(['message' => 'Las constancias no están disponibles ahora.'], 503);
        }

        $attestation = $trust->attest($data['au']);

        return $attestation === null
            ? response()->json(['status' => 'none'], 404)
            : response()->json(['attestation' => $attestation]);
    }
}
