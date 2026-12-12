<?php

namespace App\Services\ApiMonitor;

use App\Models\ApiRequest;
use App\Models\ApiRequestDaily;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Folds one day of raw API requests into ApiRequestDaily rows (surface,
 * route, status class) with counts, latency percentiles and distinct callers.
 * Rebuilding a day replaces it, so running it twice changes nothing.
 */
class ApiRequestRollup
{
    /**
     * Days still to roll up: from the day after the last rolled-up one (or the
     * oldest raw row) through yesterday, so a missed night heals itself.
     *
     * @return list<CarbonImmutable>
     */
    public function pendingDays(): array
    {
        $yesterday = CarbonImmutable::yesterday();
        $last = ApiRequestDaily::query()->max('day');
        $from = $last !== null
            ? CarbonImmutable::parse($last)->addDay()
            : $this->oldestRawDay();

        if ($from === null || $from->gt($yesterday)) {
            return [];
        }

        $days = [];

        for ($day = $from; $day->lte($yesterday); $day = $day->addDay()) {
            $days[] = $day;
        }

        return $days;
    }

    /**
     * @return int the number of rollup rows written for the day
     */
    public function rollup(CarbonImmutable $day): int
    {
        $groups = [];

        ApiRequest::query()
            ->whereBetween('created_at', [$day->startOfDay(), $day->endOfDay()])
            ->select(['id', 'surface', 'route', 'status', 'duration_ms', 'exchange_partner_id', 'user_id', 'ip'])
            ->lazyById(2000)
            ->each(function (ApiRequest $request) use (&$groups): void {
                $key = implode('|', [$request->surface->value, $request->route ?? ApiRequestDaily::UNMATCHED_ROUTE, $request->statusClass()]);
                $groups[$key]['durations'][] = $request->duration_ms;
                $groups[$key]['callers'][$this->callerKey($request)] = true;
            });

        $rows = [];

        foreach ($groups as $key => $group) {
            [$surface, $route, $statusClass] = explode('|', $key);
            $durations = $group['durations'];
            sort($durations);

            $rows[] = [
                'day' => $day->toDateString(),
                'surface' => $surface,
                'route' => $route,
                'status_class' => $statusClass,
                'requests' => count($durations),
                'p50_ms' => $this->percentile($durations, 0.50),
                'p95_ms' => $this->percentile($durations, 0.95),
                'max_ms' => end($durations),
                'callers' => count($group['callers']),
            ];
        }

        DB::transaction(function () use ($day, $rows): void {
            ApiRequestDaily::query()->whereDate('day', $day->toDateString())->delete();

            foreach (array_chunk($rows, 500) as $chunk) {
                ApiRequestDaily::query()->insert($chunk);
            }
        });

        return count($rows);
    }

    /**
     * Nearest-rank percentile over an ascending list.
     *
     * @param  non-empty-list<int>  $sorted
     */
    public function percentile(array $sorted, float $rank): int
    {
        $index = (int) ceil($rank * count($sorted)) - 1;

        return $sorted[max(0, min($index, count($sorted) - 1))];
    }

    private function callerKey(ApiRequest $request): string
    {
        return match (true) {
            $request->exchange_partner_id !== null => "p{$request->exchange_partner_id}",
            $request->user_id !== null => "u{$request->user_id}",
            default => 'ip'.($request->ip ?? '-'),
        };
    }

    private function oldestRawDay(): ?CarbonImmutable
    {
        $oldest = ApiRequest::query()->min('created_at');

        return $oldest !== null ? CarbonImmutable::parse($oldest)->startOfDay() : null;
    }
}
