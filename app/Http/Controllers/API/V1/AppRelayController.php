<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\MobileApp\PullRelayKnocksRequest;
use App\Http\Requests\MobileApp\StoreRelayKnocksRequest;
use App\Services\MobileApp\AppCaseSignature;
use App\Services\MobileApp\KnockRelay;
use App\Settings\MobileAppSettings;
use Illuminate\Http\JsonResponse;

/**
 * The phone app's knocks, carried by the site for phones that never meet:
 * one phone hands its knocks over, the phone they are meant for fetches them.
 * Optional on both ends: the app works without it, and phones turn it on in
 * Ajustes. Switch: MobileAppSettings::relayKnocks.
 */
class AppRelayController extends Controller
{
    public function __construct(private KnockRelay $relay) {}

    public function store(StoreRelayKnocksRequest $request, MobileAppSettings $settings): JsonResponse
    {
        abort_unless($settings->relayKnocks, 503, 'El sitio no está llevando avisos ahora.');

        $stored = [];
        $rejected = 0;
        foreach ((array) $request->validated('knocks') as $knock) {
            $tuple = AppCaseSignature::fromBase64Url((string) $knock['t']);
            $signature = AppCaseSignature::fromBase64Url((string) $knock['s']);
            $result = $tuple === null || $signature === null ? KnockRelay::REJECTED : $this->relay->accept($tuple, $signature);

            if ($result === KnockRelay::REJECTED) {
                $rejected++;
            } else {
                $stored[] = $knock['s'];
            }
        }

        return response()->json(['stored' => $stored, 'rejected' => $rejected]);
    }

    /**
     * Still answers with the switch off, so what was already handed over reaches its phone.
     */
    public function pull(PullRelayKnocksRequest $request): JsonResponse
    {
        return response()->json($this->relay->pull(
            (string) $request->validated('au'),
            $request->caseIds(),
            (int) $request->validated('after'),
        ));
    }
}
