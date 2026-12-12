<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Services\Csp\CspReportRecorder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Where browsers send Content-Security-Policy violation reports (both `report-uri`
 * and `report-to`, see config/csp.php). Always answers 204: a browser does nothing
 * with the reply, and a probe should learn nothing from it.
 */
class CspReportController extends Controller
{
    public const MAX_BODY_BYTES = 65536;

    public function __invoke(Request $request, CspReportRecorder $recorder): Response
    {
        $body = $request->getContent();

        if ($body !== '' && strlen($body) <= self::MAX_BODY_BYTES) {
            $recorder->record($body);
        }

        return response()->noContent();
    }
}
