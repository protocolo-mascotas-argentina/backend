<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Sponsor;
use App\Models\SponsorDailyMetric;
use App\Services\Sponsors\PlacementCatalog;
use App\Services\Sponsors\SponsorCache;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Operational reporting only. Counters are impressions and clicks, never
 * "people reached": nothing about a visitor is stored, so unique reach cannot
 * be claimed.
 */
class AdminSponsorReportsController extends Controller
{
    public function __construct(
        private PlacementCatalog $catalog,
        private SponsorCache $cache,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Sponsor::class);

        $month = $this->month($request);

        $metrics = $this->metricsFor($month);

        return view('admin.sponsors.reports.index', [
            'month' => $month,
            'metrics' => $metrics,
            'bySponsor' => $metrics->groupBy(fn (SponsorDailyMetric $metric) => $metric->sponsor->name)
                ->map(fn ($rows) => [
                    'impressions' => $rows->sum('impressions'),
                    'clicks' => $rows->sum('clicks'),
                ]),
            'byZone' => $metrics->groupBy(fn (SponsorDailyMetric $metric) => $metric->zone->name)
                ->map(fn ($rows) => [
                    'impressions' => $rows->sum('impressions'),
                    'clicks' => $rows->sum('clicks'),
                ]),
            'catalog' => $this->catalog,
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $this->authorize('viewAny', Sponsor::class);

        $month = $this->month($request);
        $metrics = $this->metricsFor($month);
        $filename = 'patrocinios-'.$month->format('Y-m').'.csv';

        return response()->streamDownload(function () use ($metrics): void {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, ['date', 'sponsor', 'contract_reference', 'zone', 'placement', 'impressions', 'clicks']);

            foreach ($metrics as $metric) {
                fputcsv($handle, [
                    $metric->date->toDateString(),
                    $metric->sponsor->name,
                    $metric->contract->reference,
                    $metric->zone->name,
                    $metric->placement_code,
                    $metric->impressions,
                    $metric->clicks,
                ]);
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    /**
     * Manual escape hatch for the sponsorship cache. Invalidation is automatic;
     * this exists so an administrator never has to wait out a ttl.
     */
    public function clearCache(): RedirectResponse
    {
        $this->authorize('create', Sponsor::class);

        $this->cache->flush();

        return back()->with('success', __('sponsors.flash.cache_cleared'));
    }

    private function month(Request $request): Carbon
    {
        $month = $request->string('month')->toString();

        return $month !== ''
            ? Carbon::createFromFormat('Y-m', $month)->startOfMonth()
            : now()->startOfMonth();
    }

    /**
     * @return Collection<int, SponsorDailyMetric>
     */
    private function metricsFor(Carbon $month): Collection
    {
        return SponsorDailyMetric::query()
            ->with(['sponsor', 'contract', 'zone'])
            ->whereBetween('date', [$month->copy()->startOfMonth(), $month->copy()->endOfMonth()])
            ->orderBy('date')
            ->get();
    }
}
