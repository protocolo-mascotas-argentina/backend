<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\MobileApp\StoreAppStatsRequest;
use App\Services\MobileApp\AppStats;
use App\Settings\MobileAppSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Daily usage reports from the phone app (mm-mobile docs/stats.md): no key,
 * no signature, a random stats ID. Switch: MobileAppSettings::acceptStats.
 */
class AppStatsController extends Controller
{
    public function store(StoreAppStatsRequest $request, MobileAppSettings $settings, AppStats $stats): JsonResponse
    {
        abort_unless($settings->acceptStats, 503, 'El sitio no está recibiendo estadísticas ahora.');
        abort_unless($stats->saltAccepted((string) $request->validated('salt')), 409, 'Sal vencida: pedí la configuración de nuevo.');

        /** @var list<array<string, mixed>> $reports */
        $reports = array_values((array) $request->validated('reports'));

        return response()->json($stats->accept((string) $request->validated('id'), (string) $request->validated('salt'), $reports, (string) $request->ip()));
    }

    /**
     * How many phones hold each case (docs/stats.md, "Reach shown to the
     * family"). No stats ID: the phone asks about its own open cases.
     */
    public function reach(Request $request, MobileAppSettings $settings, AppStats $stats): JsonResponse
    {
        abort_unless($settings->acceptStats, 503, 'El sitio no está recibiendo estadísticas ahora.');
        $data = $request->validate([
            'salt' => ['required', 'string', 'max:8'],
            'h' => ['required', 'array', 'min:1', 'max:'.AppStats::MAX_REACH],
            'h.*' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{11}$/'],
        ]);
        abort_unless($stats->saltAccepted((string) $data['salt']), 409, 'Sal vencida: pedí la configuración de nuevo.');

        /** @var list<string> $hashes */
        $hashes = array_values($data['h']);

        return response()->json($stats->reach((string) $data['salt'], $hashes));
    }
}
