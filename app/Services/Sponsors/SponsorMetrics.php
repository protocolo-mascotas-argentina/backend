<?php

namespace App\Services\Sponsors;

use App\Models\SponsorDailyMetric;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Aggregated impression and click counters.
 *
 * Writes happen after the response has been sent and are swallowed on failure:
 * losing a counter is acceptable, breaking a public page is not.
 */
class SponsorMetrics
{
    public function recordImpression(SponsorPlacementView $view): void
    {
        $this->defer(fn () => $this->increment(
            $view->sponsorId,
            $view->contractId,
            $view->zoneId,
            $view->placementCode,
            impressions: 1,
        ));
    }

    public function recordClick(int $sponsorId, int $contractId, int $zoneId, string $placementCode): void
    {
        $this->defer(fn () => $this->increment(
            $sponsorId,
            $contractId,
            $zoneId,
            $placementCode,
            clicks: 1,
        ));
    }

    /**
     * Atomic upsert: concurrent renders add to the same daily row instead of
     * racing a read-modify-write.
     */
    public function increment(
        int $sponsorId,
        int $contractId,
        int $zoneId,
        string $placementCode,
        int $impressions = 0,
        int $clicks = 0
    ): void {
        SponsorDailyMetric::query()->upsert(
            [[
                'date' => now()->toDateString(),
                'sponsor_id' => $sponsorId,
                'contract_id' => $contractId,
                'zone_id' => $zoneId,
                'placement_code' => $placementCode,
                'impressions' => $impressions,
                'clicks' => $clicks,
                'created_at' => now(),
                'updated_at' => now(),
            ]],
            ['date', 'sponsor_id', 'contract_id', 'zone_id', 'placement_code'],
            [
                'impressions' => DB::raw('impressions + '.$impressions),
                'clicks' => DB::raw('clicks + '.$clicks),
                'updated_at',
            ]
        );
    }

    private function defer(callable $callback): void
    {
        $guarded = function () use ($callback): void {
            try {
                $callback();
            } catch (Throwable $exception) {
                report($exception);
            }
        };

        if (app()->runningInConsole()) {
            $guarded();

            return;
        }

        dispatch($guarded)->afterResponse();
    }
}
