<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\MobileApp\StoreAppReportRequest;
use App\Services\MobileApp\AppModeration;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The phone app (mm-mobile) reporting a case it received, and fetching the
 * removals every phone obeys.
 */
class AppModerationController extends Controller
{
    public function store(StoreAppReportRequest $request, AppModeration $moderation): JsonResponse
    {
        ['report' => $report, 'created' => $created] = $moderation->submit($request);

        return response()->json(['id' => $report->id, 'status' => 'received'], $created ? 201 : 200);
    }

    public function tombstones(Request $request, AppModeration $moderation): JsonResponse
    {
        return response()->json($moderation->since(max(0, (int) $request->query('since', '0'))));
    }
}
