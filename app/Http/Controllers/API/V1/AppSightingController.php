<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\MobileApp\StoreAppSightingRequest;
use App\Services\MobileApp\AppCaseSignature;
use App\Services\MobileApp\AppSightings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The phone app (mm-mobile) sending a seen case, kept as a quick sighting.
 */
class AppSightingController extends Controller
{
    public function store(StoreAppSightingRequest $request, AppSightings $sightings): JsonResponse
    {
        ['sighting' => $sighting, 'created' => $created] = $sightings->submit($request);

        return response()->json($sightings->status($sighting), $created ? 201 : 200);
    }

    /**
     * Where the phone's own sightings stand now (in review, out, rejected),
     * by the ids the site gave back. Signed by the phone key ("sighting-status"
     * over the ids, comma-separated); only that key's sightings answer.
     */
    public function status(Request $request, AppCaseSignature $signature, AppSightings $sightings): JsonResponse
    {
        $data = $request->validate([
            'au' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{43}$/'],
            't' => ['required', 'integer'],
            'sig' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{86}$/'],
            'ids' => ['required', 'array', 'min:1', 'max:100'],
            'ids.*' => ['integer', 'min:1'],
        ]);

        $ids = array_map('intval', $data['ids']);

        if (! $signature->verify('sighting-status', $data['au'], (int) $data['t'], $data['sig'], [implode(',', $ids)])) {
            return response()->json(['message' => 'Firma inválida o vencida.'], 422);
        }

        return response()->json(['sightings' => $sightings->statuses($data['au'], $ids)]);
    }
}
