<?php

namespace App\Services\MobileApp;

use App\Models\AppCaseSubmission;
use App\Settings\MobileAppSettings;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * What the staff dashboard shows from the app's usage reports (mm-mobile
 * docs/stats.md): growth, network, case spread and the map. Suspect reports
 * are always left out; `trusted` keeps only phones that hold a site
 * attestation, meeting receipts from two keys or a published case.
 */
class AppStatsDashboard
{
    /** Phones per case, buckets for the reach distribution. */
    public const array REACH = [[1, 1], [2, 4], [5, 9], [10, 24], [25, null]];

    private const array MOVED = ['qr', 'rtc', 'file', 'link'];

    public function __construct(private MobileAppSettings $settings) {}

    private function reports(bool $trusted): Builder
    {
        return DB::table('app_stat_reports')
            ->where('suspect', false)
            ->when($trusted, fn (Builder $q) => $q->where(fn (Builder $q) => $q->where('att', true)->orWhere('met', true)->orWhere('pub', true)));
    }

    private function trustedIds(): Builder
    {
        return $this->reports(true)->select('stats_id');
    }

    private function arrivals(bool $trusted): Builder
    {
        return DB::table('app_stat_arrivals')->where('suspect', false)->when($trusted, fn (Builder $q) => $q->whereIn('stats_id', $this->trustedIds()));
    }

    private function holdings(bool $trusted): Builder
    {
        return DB::table('app_stat_holdings')->where('suspect', false)->when($trusted, fn (Builder $q) => $q->whereIn('stats_id', $this->trustedIds()));
    }

    /**
     * Active and new phones per day, monthly actives, retention cohorts by
     * week of first report, and versions and platforms of the last 7 days.
     *
     * @return array<string, mixed>
     */
    public function growth(int $days, bool $trusted): array
    {
        $from = now()->subDays($days)->toDateString();
        $daily = $this->reports($trusted)
            ->where('day', '>=', $from)
            ->groupBy('day')->orderBy('day')
            ->selectRaw('day, count(distinct stats_id) as phones, sum(`first`) as fresh')
            ->get();

        $cohortFrom = now()->subWeeks(12)->startOfWeek()->toDateString();
        $firsts = $this->reports($trusted)->where('first', true)->where('day', '>=', $cohortFrom)->get(['stats_id', 'day', 'week']);
        $last = $firsts->isEmpty() ? collect() : DB::table('app_stat_reports')
            ->whereIn('stats_id', $firsts->pluck('stats_id'))
            ->groupBy('stats_id')
            ->selectRaw('stats_id, max(day) as last')
            ->pluck('last', 'stats_id');
        $today = now()->startOfDay();
        $cohorts = $firsts->groupBy('week')->sortKeys()->map(function (Collection $rows) use ($last, $today) {
            $back = fn (int $n) => $rows->filter(fn ($r) => Carbon::parse($r->day)->addDays($n)->lte($today));
            $came = fn (int $n) => $back($n)->filter(fn ($r) => Carbon::parse($last[$r->stats_id] ?? $r->day)->gte(Carbon::parse($r->day)->addDays($n)))->count();

            return [
                'new' => $rows->count(),
                'd7' => $back(7)->count() ? round(100 * $came(7) / $back(7)->count()) : null,
                'd30' => $back(30)->count() ? round(100 * $came(30) / $back(30)->count()) : null,
            ];
        });

        $week = now()->subDays(7)->toDateString();

        return [
            'daily' => $daily,
            'mau' => $this->reports($trusted)->where('day', '>=', now()->subDays(30)->toDateString())->distinct()->count('stats_id'),
            'wau' => $this->reports($trusted)->where('day', '>=', $week)->distinct()->count('stats_id'),
            'cohorts' => $cohorts,
            'versions' => $this->reports($trusted)->where('day', '>=', $week)->groupBy('version')->selectRaw('version, count(distinct stats_id) as phones')->orderByDesc('phones')->limit(10)->get(),
            'platforms' => $this->reports($trusted)->where('day', '>=', $week)->groupBy('os', 'pwa')->selectRaw('os, pwa, count(distinct stats_id) as phones')->orderByDesc('phones')->get(),
        ];
    }

    /**
     * Syncs per day by transport, peers per active phone, and the share of
     * phones of the last 7 days with each trust flag.
     *
     * @return array<string, mixed>
     */
    public function network(int $days, bool $trusted): array
    {
        $daily = $this->reports($trusted)
            ->where('day', '>=', now()->subDays($days)->toDateString())
            ->groupBy('day')->orderBy('day')
            ->selectRaw('day, sum(syncs_qr) as qr, sum(syncs_rtc) as rtc, sum(syncs_file) as file, sum(syncs_link) as link, sum(peers) as peers, count(distinct stats_id) as phones')
            ->get();
        $last = $this->reports($trusted)->where('day', '>=', now()->subDays(7)->toDateString());
        $phones = (clone $last)->distinct()->count('stats_id');
        $share = fn (string $flag) => $phones ? round(100 * (clone $last)->where($flag, true)->distinct()->count('stats_id') / $phones) : 0;

        return [
            'daily' => $daily,
            'peersPerPhone' => $daily->sum('phones') ? round($daily->sum('peers') / $daily->sum('phones'), 2) : 0,
            'phones' => $phones,
            'att' => $share('att'),
            'met' => $share('met'),
            'pub' => $share('pub'),
        ];
    }

    /**
     * Cases moving phone to phone per week, how many phones held each case in
     * the latest full week, how long cases took to reach 10 phones, and the
     * cases with the most reach (named when they are posts here).
     *
     * @return array<string, mixed>
     */
    public function spread(int $weeks, bool $trusted): array
    {
        $from = now()->subWeeks($weeks)->startOfWeek()->toDateString();
        $weekly = $this->arrivals($trusted)
            ->where('day', '>=', $from)->whereIn('how', self::MOVED)
            ->groupBy('week')->orderBy('week')
            ->selectRaw('week, count(distinct case_hash) as cases, count(*) as arrivals, count(distinct stats_id) as phones')
            ->get();

        $latest = $this->holdings($trusted)->max('week');
        $reach = $latest ? $this->holdings($trusted)->where('week', $latest)->groupBy('salt_id', 'case_hash')->selectRaw('salt_id, case_hash, count(*) as phones')->get() : collect();
        $buckets = [];
        foreach (self::REACH as [$lo, $hi]) {
            $buckets[$hi === null ? $lo.'+' : ($lo === $hi ? (string) $lo : $lo.'–'.$hi)] = $reach->filter(fn ($r) => $r->phones >= $lo && ($hi === null || $r->phones <= $hi))->count();
        }

        $salt = $this->settings->statsSaltId;
        $big = $this->arrivals($trusted)->where('salt_id', $salt)->where('day', '>=', $from)
            ->groupBy('case_hash')->havingRaw('count(distinct stats_id) >= 10')->select('case_hash');
        $toTen = $this->arrivals($trusted)->where('salt_id', $salt)->whereIn('case_hash', $big)
            ->orderBy('case_hash')->orderBy('day')->get(['case_hash', 'day'])
            ->groupBy('case_hash')
            ->map(fn (Collection $rows) => (int) Carbon::parse($rows->first()->day)->diffInDays(Carbon::parse($rows->values()[9]->day)))
            ->sort()->values();

        $names = $this->names();
        $top = $reach->sortByDesc('phones')->take(20)->map(fn ($r) => [
            'hash' => $r->case_hash,
            'phones' => (int) $r->phones,
            'name' => $r->salt_id === $salt ? ($names[$r->case_hash] ?? null) : null,
        ])->values();

        return [
            'weekly' => $weekly,
            'week' => $latest,
            'held' => $reach->count(),
            'buckets' => $buckets,
            'toTen' => $toTen->isEmpty() ? null : $toTen[intdiv($toTen->count(), 2)],
            'toTenCount' => $toTen->count(),
            'top' => $top,
        ];
    }

    /**
     * Per province and per cell for one week: active phones, phones placed by
     * each source, and cases arriving phone to phone.
     *
     * @return array<string, mixed>
     */
    public function map(?string $week, bool $trusted): array
    {
        $weeks = DB::table('app_stat_reports')->where('suspect', false)->distinct()->orderByDesc('week')->limit(26)->pluck('week');
        $week ??= $weeks->first();
        $phones = $this->reports($trusted)->where('week', $week)
            ->groupBy('province')->selectRaw('province, count(distinct stats_id) as phones')->pluck('phones', 'province');
        $moved = $this->arrivals($trusted)->where('week', $week)->whereIn('how', self::MOVED)
            ->groupBy('province')->selectRaw('province, count(*) as arrivals, count(distinct case_hash) as cases')->get()->keyBy('province');
        $provinces = $phones->keys()->merge($moved->keys())->unique()->map(fn ($p) => [
            'province' => $p ?: 'Sin ubicar',
            'phones' => $phones[$p] ?? 0,
            'arrivals' => $moved[$p]->arrivals ?? 0,
            'cases' => $moved[$p]->cases ?? 0,
        ])->sortByDesc('phones')->values();
        $cells = $this->arrivals($trusted)->where('week', $week)->whereIn('how', self::MOVED)->whereNotNull('cell')
            ->groupBy('cell', 'province')->selectRaw('cell, province, count(*) as arrivals, count(distinct stats_id) as phones')
            ->orderByDesc('arrivals')->limit(40)->get();

        return ['week' => $week, 'weeks' => $weeks, 'provinces' => $provinces, 'cells' => $cells];
    }

    /**
     * Hash → label for cases the site knows under this year's salt: imported
     * posts (`mm:{pet}`) and app cases published here. Kept an hour.
     *
     * @return array<string, array{label: string, pet: int|null}>
     */
    public function names(): array
    {
        $salt = $this->settings->statsSalt;

        return Cache::remember('app-stats-names:'.$this->settings->statsSaltId, 3600, function () use ($salt) {
            $out = [];
            DB::table('pets')->where('created_at', '>=', now()->subMonths(13))->orderBy('id')->select('id')
                ->chunk(5000, function ($ids) use (&$out, $salt) {
                    foreach ($ids as $p) {
                        $out[AppStats::hashId($salt, 'mm:'.$p->id)] = ['label' => 'Publicación #'.$p->id, 'pet' => (int) $p->id];
                    }
                });
            AppCaseSubmission::query()->whereNotNull('form_submission_id')->select(['id', 'case_id', 'kind'])
                ->chunk(2000, function ($subs) use (&$out, $salt) {
                    foreach ($subs as $s) {
                        $out[AppStats::hashId($salt, $s->case_id)] = ['label' => 'Caso de la app publicado (envío #'.$s->id.')', 'pet' => null];
                    }
                });

            return $out;
        });
    }

    /**
     * Sums raw rows older than `$before` into weekly figures per province and
     * deletes them. Returns how many weeks were summed.
     */
    public function rollup(Carbon $before): int
    {
        $day = $before->toDateString();
        $weekBefore = $before->format('o-\WW');
        $weeks = DB::table('app_stat_reports')->where('day', '<', $day)->distinct()->pluck('week');
        foreach ($weeks as $week) {
            $rows = [];
            $put = function (?string $province, string $metric, int $value) use (&$rows, $week) {
                $rows[] = ['week' => $week, 'province' => $province ?? '', 'metric' => $metric, 'value' => $value];
            };
            $reports = DB::table('app_stat_reports')->where('week', $week)->where('suspect', false)
                ->groupBy('province')
                ->selectRaw('province, count(distinct stats_id) as phones, sum(`first`) as fresh, sum(syncs_qr + syncs_rtc + syncs_file + syncs_link) as syncs, sum(received) as received, sum(sent) as sent, sum(created) as created, sum(reunited) as reunited')
                ->get();
            foreach ($reports as $r) {
                foreach (['phones', 'fresh', 'syncs', 'received', 'sent', 'created', 'reunited'] as $m) {
                    $put($r->province, $m, (int) $r->{$m});
                }
            }
            $moved = DB::table('app_stat_arrivals')->where('week', $week)->where('suspect', false)->whereIn('how', self::MOVED)
                ->groupBy('province')->selectRaw('province, count(distinct case_hash) as cases')->get();
            foreach ($moved as $r) {
                $put($r->province, 'cases_moving', (int) $r->cases);
            }
            DB::table('app_stat_weekly')->upsert($rows, ['week', 'province', 'metric'], ['value']);
        }

        DB::table('app_stat_reports')->where('day', '<', $day)->delete();
        DB::table('app_stat_arrivals')->where('day', '<', $day)->delete();
        DB::table('app_stat_holdings')->where('week', '<', $weekBefore)->delete();

        return $weeks->count();
    }
}
