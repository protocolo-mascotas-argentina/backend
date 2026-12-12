<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ApiSurface;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateApiMonitorSettingsRequest;
use App\Models\ApiRequest;
use App\Models\ExchangePartner;
use App\Services\ApiMonitor\ApiTraffic;
use App\Settings\ApiMonitorSettings;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Throwable;

/**
 * Read-only watch over the outside-facing API surfaces: health per surface,
 * daily trend, who is slow, noisy or refused, and every call for
 * ApiMonitorSettings::retentionDays.
 */
class ApiRequestsController extends Controller
{
    private const int TREND_DAYS = 30;

    public function index(Request $request, ApiTraffic $traffic, ApiMonitorSettings $settings): View
    {
        $window = array_key_exists((string) $request->query('ventana'), ApiTraffic::WINDOWS) ? (string) $request->query('ventana') : '24h';
        $surface = ApiSurface::tryFrom((string) $request->query('superficie', ''));
        $since = $traffic->since($window);

        $trend = $traffic->trend(self::TREND_DAYS, $surface);

        return view('admin.system.api-requests', [
            'window' => $window,
            'windows' => ApiTraffic::WINDOWS,
            'surface' => $surface,
            'surfaces' => $traffic->surfaces($since),
            'trend' => $trend,
            'trendMax' => max(1, (int) $trend->max('total')),
            'slowest' => $traffic->slowestRoutes($since),
            'noisiest' => $traffic->noisiestIps($since),
            'rejected' => $traffic->refused($since, [401, 403]),
            'throttled' => $traffic->refused($since, [429]),
            'settings' => $settings,
        ]);
    }

    public function requests(Request $request, ApiTraffic $traffic, ApiMonitorSettings $settings): View
    {
        $filters = $this->filters($request);
        $partner = $filters['partner'] !== null ? ExchangePartner::query()->find($filters['partner']) : null;
        $isCallerView = $filters['partner'] !== null || $filters['ip'] !== null;

        return view('admin.system.api-requests-log', [
            'filters' => $filters,
            'surfaces' => ApiSurface::cases(),
            'requests' => $traffic->log($filters),
            'partner' => $partner,
            'callerSummary' => $isCallerView ? $traffic->summary($filters) : null,
            'retentionDays' => $settings->retentionDays,
        ]);
    }

    public function show(ApiRequest $apiRequest): View
    {
        return view('admin.system.api-requests-show', [
            'apiRequest' => $apiRequest->load(['exchangePartner:id,name', 'user:id,name,email']),
        ]);
    }

    public function updateSettings(UpdateApiMonitorSettingsRequest $request, ApiMonitorSettings $settings): RedirectResponse
    {
        $settings->enabled = $request->boolean('enabled');
        $settings->logMeidam = $request->boolean('log_meidam');
        $settings->logPublicApi = $request->boolean('log_public_api');
        $settings->logMcp = $request->boolean('log_mcp');
        $settings->logWebhooks = $request->boolean('log_webhooks');
        $settings->retentionDays = $request->integer('retention_days');
        $settings->save();

        activity()->causedBy($request->user())->withProperties($request->validated())->log('actualizó el registro de pedidos a la API');

        return redirect()->route('admin.system.api.index')->with('success', 'Ajustes del registro guardados.');
    }

    /**
     * @return array{surface: ApiSurface|null, route: string|null, status_class: string|null, status: int|null, partner: int|null, ip: string|null, user: int|null, from: CarbonImmutable|null, to: CarbonImmutable|null}
     */
    private function filters(Request $request): array
    {
        $statusClass = (string) $request->query('clase', '');
        $status = (int) $request->query('estado', 0);
        $ip = trim((string) $request->query('ip', ''));
        $route = trim((string) $request->query('ruta', ''));

        return [
            'surface' => ApiSurface::tryFrom((string) $request->query('superficie', '')),
            'route' => $route !== '' ? mb_substr($route, 0, 120) : null,
            'status_class' => in_array($statusClass, ['2xx', '3xx', '4xx', '5xx'], true) ? $statusClass : null,
            'status' => $status >= 100 && $status <= 599 ? $status : null,
            'partner' => $request->integer('socio') ?: null,
            'ip' => filter_var($ip, FILTER_VALIDATE_IP) !== false ? $ip : null,
            'user' => $request->integer('usuario') ?: null,
            'from' => $this->date($request->query('desde')),
            'to' => $this->date($request->query('hasta')),
        ];
    }

    private function date(mixed $value): ?CarbonImmutable
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        try {
            return CarbonImmutable::createFromFormat('Y-m-d', $value) ?: null;
        } catch (Throwable) {
            return null;
        }
    }
}
