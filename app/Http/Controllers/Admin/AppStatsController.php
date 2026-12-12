<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\MobileApp\AppStatsDashboard;
use App\Settings\MobileAppSettings;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Staff dashboard for the phone app's usage reports (mm-mobile
 * docs/stats.md): growth, network, case spread and map. Estimates.
 */
class AppStatsController extends Controller
{
    public function __invoke(Request $request, AppStatsDashboard $stats, MobileAppSettings $settings): View
    {
        $this->authorize('system');
        $data = $request->validate([
            'confiables' => ['sometimes', 'boolean'],
            'semana' => ['sometimes', 'nullable', 'string', 'regex:/^\d{4}-W\d{2}$/'],
        ]);
        $trusted = (bool) ($data['confiables'] ?? false);

        return view('admin.mobile-app.stats', [
            'settings' => $settings,
            'trusted' => $trusted,
            'growth' => $stats->growth(60, $trusted),
            'network' => $stats->network(60, $trusted),
            'spread' => $stats->spread(12, $trusted),
            'map' => $stats->map($data['semana'] ?? null, $trusted),
        ]);
    }
}
