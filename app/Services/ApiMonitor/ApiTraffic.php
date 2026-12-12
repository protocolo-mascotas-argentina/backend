<?php

namespace App\Services\ApiMonitor;

use App\Enums\ApiSurface;
use App\Models\ApiRequest;
use App\Models\ApiRequestDaily;
use App\Models\ExchangePartner;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * What /admin/sistema/api reads: per-surface health over a window, the daily
 * trend (rollups plus today live), the top lists and the filtered log.
 */
class ApiTraffic
{
    /**
     * @var array<string, string> window key => label
     */
    public const array WINDOWS = ['24h' => 'Últimas 24 h', '7d' => 'Últimos 7 días', '30d' => 'Últimos 30 días'];

    public function since(string $window): CarbonImmutable
    {
        return match ($window) {
            '7d' => CarbonImmutable::now()->subDays(7),
            '30d' => CarbonImmutable::now()->subDays(30),
            default => CarbonImmutable::now()->subDay(),
        };
    }

    /**
     * @return Collection<string, array{surface: ApiSurface, requests: int, client_errors: int, server_errors: int, throttled: int, rejected: int, callers: int, p50: int|null, p95: int|null}>
     */
    public function surfaces(CarbonImmutable $since): Collection
    {
        $rows = ApiRequest::query()
            ->where('created_at', '>=', $since)
            ->selectRaw('surface, count(*) as requests')
            ->selectRaw('sum(case when status between 400 and 499 then 1 else 0 end) as client_errors')
            ->selectRaw('sum(case when status >= 500 then 1 else 0 end) as server_errors')
            ->selectRaw('sum(case when status = 429 then 1 else 0 end) as throttled')
            ->selectRaw('sum(case when status in (401, 403) then 1 else 0 end) as rejected')
            ->selectRaw("count(distinct coalesce(concat('p', exchange_partner_id), concat('u', user_id), ip)) as callers")
            ->groupBy('surface')
            ->toBase()
            ->get()
            ->keyBy('surface');

        return collect(ApiSurface::cases())->mapWithKeys(function (ApiSurface $surface) use ($rows, $since): array {
            $row = $rows->get($surface->value);
            $requests = (int) ($row->requests ?? 0);

            return [$surface->value => [
                'surface' => $surface,
                'requests' => $requests,
                'client_errors' => (int) ($row->client_errors ?? 0),
                'server_errors' => (int) ($row->server_errors ?? 0),
                'throttled' => (int) ($row->throttled ?? 0),
                'rejected' => (int) ($row->rejected ?? 0),
                'callers' => (int) ($row->callers ?? 0),
                'p50' => $this->percentile($surface, $since, $requests, 0.50),
                'p95' => $this->percentile($surface, $since, $requests, 0.95),
            ]];
        });
    }

    /**
     * Requests per day split by outcome, oldest first: rollups for past days,
     * raw rows for today.
     *
     * @return Collection<int, array{day: CarbonImmutable, ok: int, client_errors: int, server_errors: int, total: int}>
     */
    public function trend(int $days, ?ApiSurface $surface = null): Collection
    {
        $today = CarbonImmutable::today();
        $from = $today->subDays($days - 1);

        $past = ApiRequestDaily::query()
            ->where('day', '>=', $from->toDateString())
            ->where('day', '<', $today->toDateString())
            ->when($surface, fn (Builder $query) => $query->where('surface', $surface))
            ->selectRaw('day, status_class, sum(requests) as total')
            ->groupBy('day', 'status_class')
            ->toBase()
            ->get()
            ->groupBy(fn (object $row): string => CarbonImmutable::parse($row->day)->toDateString());

        $live = ApiRequest::query()
            ->where('created_at', '>=', $today)
            ->when($surface, fn (Builder $query) => $query->where('surface', $surface))
            ->selectRaw("concat(floor(status / 100), 'xx') as status_class, count(*) as total")
            ->groupBy('status_class')
            ->toBase()
            ->get();

        return collect(range(0, $days - 1))->map(function (int $offset) use ($from, $today, $past, $live): array {
            $day = $from->addDays($offset);
            $rows = $day->equalTo($today) ? $live : $past->get($day->toDateString(), collect());
            $byClass = $rows->pluck('total', 'status_class')->map(fn ($total): int => (int) $total);
            $client = (int) $byClass->get('4xx', 0);
            $server = (int) $byClass->get('5xx', 0);
            $total = (int) $byClass->sum();

            return ['day' => $day, 'ok' => $total - $client - $server, 'client_errors' => $client, 'server_errors' => $server, 'total' => $total];
        });
    }

    /**
     * @return Collection<int, \stdClass> rows of surface, route, requests, avg_ms, max_ms, server_errors
     */
    public function slowestRoutes(CarbonImmutable $since, int $limit = 10): Collection
    {
        return ApiRequest::query()
            ->where('created_at', '>=', $since)
            ->whereNotNull('route')
            ->selectRaw('surface, route, count(*) as requests, avg(duration_ms) as avg_ms, max(duration_ms) as max_ms')
            ->selectRaw('sum(case when status >= 500 then 1 else 0 end) as server_errors')
            ->groupBy('surface', 'route')
            ->orderByDesc('avg_ms')
            ->limit($limit)
            ->toBase()
            ->get();
    }

    /**
     * Anonymous callers (no partner key, no account) by volume.
     *
     * @return Collection<int, \stdClass> rows of ip, requests, errors, last_seen (CarbonImmutable)
     */
    public function noisiestIps(CarbonImmutable $since, int $limit = 10): Collection
    {
        return ApiRequest::query()
            ->where('created_at', '>=', $since)
            ->whereNull('exchange_partner_id')
            ->whereNull('user_id')
            ->selectRaw('ip, count(*) as requests, sum(case when status >= 400 then 1 else 0 end) as errors, max(created_at) as last_seen')
            ->groupBy('ip')
            ->orderByDesc('requests')
            ->limit($limit)
            ->toBase()
            ->get()
            ->each(fn (object $row) => $row->last_seen = CarbonImmutable::parse($row->last_seen));
    }

    /**
     * Who gets refused most for one set of statuses (401/403 or 429): by
     * partner key when one was presented, by IP otherwise.
     *
     * @param  list<int>  $statuses
     * @return Collection<int, array{partner: ExchangePartner|null, ip: string|null, requests: int, last_seen: CarbonImmutable}>
     */
    public function refused(CarbonImmutable $since, array $statuses, int $limit = 10): Collection
    {
        $rows = ApiRequest::query()
            ->where('created_at', '>=', $since)
            ->whereIn('status', $statuses)
            ->selectRaw('exchange_partner_id, case when exchange_partner_id is null then ip end as caller_ip, count(*) as requests, max(created_at) as last_seen')
            ->groupBy('exchange_partner_id', 'caller_ip')
            ->orderByDesc('requests')
            ->limit($limit)
            ->toBase()
            ->get();

        $partners = ExchangePartner::query()->whereIn('id', $rows->pluck('exchange_partner_id')->filter())->get()->keyBy('id');

        return $rows->map(fn (object $row): array => [
            'partner' => $row->exchange_partner_id !== null ? $partners->get($row->exchange_partner_id) : null,
            'ip' => $row->caller_ip !== null ? (string) $row->caller_ip : null,
            'requests' => (int) $row->requests,
            'last_seen' => CarbonImmutable::parse($row->last_seen),
        ]);
    }

    /**
     * @param  array{surface?: ApiSurface|null, route?: string|null, status_class?: string|null, status?: int|null, partner?: int|null, ip?: string|null, user?: int|null, from?: CarbonImmutable|null, to?: CarbonImmutable|null}  $filters
     * @return LengthAwarePaginator<int, ApiRequest>
     */
    public function log(array $filters, int $perPage = 50): LengthAwarePaginator
    {
        return $this->filtered($filters)
            ->with(['exchangePartner:id,name', 'user:id,name'])
            ->select(['id', 'surface', 'method', 'route', 'path', 'operation', 'status', 'duration_ms', 'ip', 'exchange_partner_id', 'user_id', 'created_at'])
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Totals by status class for the filtered rows, for the caller view header.
     *
     * @param  array{surface?: ApiSurface|null, route?: string|null, status_class?: string|null, status?: int|null, partner?: int|null, ip?: string|null, user?: int|null, from?: CarbonImmutable|null, to?: CarbonImmutable|null}  $filters
     * @return array{total: int, by_class: Collection<string, int>, first_seen: CarbonImmutable|null, last_seen: CarbonImmutable|null, avg_ms: int}
     */
    public function summary(array $filters): array
    {
        $row = $this->filtered($filters)
            ->selectRaw('count(*) as total, min(created_at) as first_seen, max(created_at) as last_seen, avg(duration_ms) as avg_ms')
            ->toBase()
            ->first();

        $byClass = $this->filtered($filters)
            ->selectRaw("concat(floor(status / 100), 'xx') as status_class, count(*) as total")
            ->groupBy('status_class')
            ->toBase()
            ->pluck('total', 'status_class')
            ->map(fn ($total): int => (int) $total)
            ->sortKeys();

        return [
            'total' => (int) ($row->total ?? 0),
            'by_class' => $byClass,
            'first_seen' => isset($row->first_seen) ? CarbonImmutable::parse($row->first_seen) : null,
            'last_seen' => isset($row->last_seen) ? CarbonImmutable::parse($row->last_seen) : null,
            'avg_ms' => (int) round((float) ($row->avg_ms ?? 0)),
        ];
    }

    /**
     * @param  array{surface?: ApiSurface|null, route?: string|null, status_class?: string|null, status?: int|null, partner?: int|null, ip?: string|null, user?: int|null, from?: CarbonImmutable|null, to?: CarbonImmutable|null}  $filters
     * @return Builder<ApiRequest>
     */
    private function filtered(array $filters): Builder
    {
        $statusClass = $filters['status_class'] ?? null;

        return ApiRequest::query()
            ->when($filters['surface'] ?? null, fn (Builder $query, ApiSurface $surface) => $query->where('surface', $surface))
            ->when($filters['route'] ?? null, fn (Builder $query, string $route) => $route === ApiRequestDaily::UNMATCHED_ROUTE ? $query->whereNull('route') : $query->where('route', $route))
            ->when($statusClass, fn (Builder $query) => $query->whereBetween('status', [(int) $statusClass[0] * 100, (int) $statusClass[0] * 100 + 99]))
            ->when($filters['status'] ?? null, fn (Builder $query, int $status) => $query->where('status', $status))
            ->when($filters['partner'] ?? null, fn (Builder $query, int $partner) => $query->where('exchange_partner_id', $partner))
            ->when($filters['ip'] ?? null, fn (Builder $query, string $ip) => $query->where('ip', $ip))
            ->when($filters['user'] ?? null, fn (Builder $query, int $user) => $query->where('user_id', $user))
            ->when($filters['from'] ?? null, fn (Builder $query, CarbonImmutable $from) => $query->where('created_at', '>=', $from->startOfDay()))
            ->when($filters['to'] ?? null, fn (Builder $query, CarbonImmutable $to) => $query->where('created_at', '<=', $to->endOfDay()));
    }

    private function percentile(ApiSurface $surface, CarbonImmutable $since, int $requests, float $rank): ?int
    {
        if ($requests === 0) {
            return null;
        }

        $offset = max(0, (int) ceil($rank * $requests) - 1);

        $value = ApiRequest::query()
            ->where('surface', $surface)
            ->where('created_at', '>=', $since)
            ->orderBy('duration_ms')
            ->offset($offset)
            ->limit(1)
            ->value('duration_ms');

        return $value !== null ? (int) $value : null;
    }
}
