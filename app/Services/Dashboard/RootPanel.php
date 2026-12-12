<?php

namespace App\Services\Dashboard;

use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\PetComparison;
use App\Models\ReunitedPet;
use App\Models\SeenPet;
use App\Models\User;
use App\Settings\MatchingSettings;
use App\Utils\Enums\PostStatus;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Real data behind the root (platform oversight) dashboard panel.
 *
 * Day-to-day moderation lives in the moderation panel; this one answers
 * "is the platform healthy and growing?".
 */
class RootPanel
{
    protected const STATS_TTL = 300;

    protected const GROWTH_WEEKS = 8;

    protected const FAILED_JOBS_LIMIT = 5;

    public function __construct(protected MatchingSettings $settings) {}

    /**
     * @return array{
     *     stats: array<int, array{label: string, value: string, hint: string, icon: string, tone: string}>,
     *     failedJobs: array<int, array<string, mixed>>,
     *     failedJobsCount: int,
     *     queueBacklog: ?int,
     *     matching: array{comparisonThreshold: int, matchThreshold: int, comparisonsToday: int, aboveThresholdToday: int},
     *     growth: array<int, array{label: string, value: int, percentage: int}>
     * }
     */
    public function for(): array
    {
        $totals = $this->totals();
        $failedJobsCount = $this->failedJobsCount();

        return [
            'stats' => [
                [
                    'label' => 'Publicaciones activas',
                    'value' => $this->format($totals['active_posts']),
                    'hint' => 'perdidos, encontrados y avistados',
                    'icon' => 'paw',
                    'tone' => 'primary',
                ],
                [
                    'label' => 'Usuarios nuevos',
                    'value' => $this->format($totals['new_users']),
                    'hint' => 'últimos 7 días',
                    'icon' => 'users',
                    'tone' => 'success',
                ],
                [
                    'label' => 'Reencuentros del mes',
                    'value' => $this->format($totals['reunions']),
                    'hint' => 'registrados este mes',
                    'icon' => 'heart',
                    'tone' => 'success',
                ],
                [
                    'label' => 'Trabajos fallidos',
                    'value' => $this->format($failedJobsCount),
                    'hint' => $failedJobsCount > 0 ? 'requieren atención' : 'sin fallos en cola',
                    'icon' => 'warning',
                    'tone' => $failedJobsCount > 0 ? 'error' : 'neutral',
                ],
            ],
            'failedJobs' => $this->failedJobs(),
            'failedJobsCount' => $failedJobsCount,
            'queueBacklog' => $this->queueBacklog(),
            'matching' => $this->matching(),
            'growth' => $this->growth(),
        ];
    }

    /**
     * @return array{active_posts: int, new_users: int, reunions: int}
     */
    protected function totals(): array
    {
        return Cache::remember('dashboard:root:totals', self::STATS_TTL, function (): array {
            $active = PostStatus::ACTIVE->value;

            return [
                'active_posts' => LostPet::query()->where('status', $active)->count()
                    + FoundPet::query()->where('status', $active)->count()
                    + SeenPet::query()->where('status', $active)->count(),

                'new_users' => User::query()->where('created_at', '>=', now()->subDays(7))->count(),

                'reunions' => ReunitedPet::query()->where('reunited_at', '>=', now()->startOfMonth())->count(),
            ];
        });
    }

    /**
     * The framework owns `failed_jobs`, so there is no model to query - the
     * admin screen for these uses the query builder the same way.
     */
    protected function failedJobsCount(): int
    {
        return DB::table('failed_jobs')->count();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function failedJobs(): array
    {
        return DB::table('failed_jobs')
            ->orderByDesc('failed_at')
            ->limit(self::FAILED_JOBS_LIMIT)
            ->get()
            ->map(fn (object $job): array => [
                'name' => $this->jobName($job->payload ?? null),
                'queue' => $job->queue ?? '',
                'failedAt' => $job->failed_at ? CarbonImmutable::parse($job->failed_at)->diffForHumans() : '',
                'url' => route('admin.system.failed-jobs.show', $job->id),
            ])
            ->all();
    }

    protected function jobName(?string $payload): string
    {
        $decoded = json_decode((string) $payload, true);

        return is_array($decoded) && filled($decoded['displayName'] ?? null)
            ? $decoded['displayName']
            : 'Job desconocido';
    }

    /**
     * Only the database driver keeps pending jobs in a table we can count.
     */
    protected function queueBacklog(): ?int
    {
        return config('queue.default') === 'database'
            ? DB::table('jobs')->count()
            : null;
    }

    /**
     * @return array{comparisonThreshold: int, matchThreshold: int, comparisonsToday: int, aboveThresholdToday: int}
     */
    protected function matching(): array
    {
        $today = now()->startOfDay();

        return [
            'comparisonThreshold' => $this->settings->comparisonThreshold,
            'matchThreshold' => $this->settings->matchThreshold,
            'comparisonsToday' => PetComparison::query()->where('created_at', '>=', $today)->count(),
            'aboveThresholdToday' => PetComparison::query()
                ->where('created_at', '>=', $today)
                ->where('match', '>=', $this->settings->matchThreshold)
                ->count(),
        ];
    }

    /**
     * New posts per ISO week, oldest first, scaled for the bar chart.
     *
     * @return array<int, array{label: string, value: int, percentage: int}>
     */
    protected function growth(): array
    {
        return Cache::remember('dashboard:root:growth', self::STATS_TTL, function (): array {
            $start = CarbonImmutable::now()->startOfWeek()->subWeeks(self::GROWTH_WEEKS - 1);

            $counts = collect([LostPet::class, FoundPet::class, SeenPet::class])
                ->flatMap(fn (string $model): Collection => $this->weeklyCounts($model, $start))
                ->groupBy('week')
                ->map(fn (Collection $rows): int => (int) $rows->sum('total'));

            $weeks = collect(range(0, self::GROWTH_WEEKS - 1))
                ->map(function (int $offset) use ($start, $counts): array {
                    $week = $start->addWeeks($offset);

                    return [
                        'label' => $week->format('d/m'),
                        'value' => (int) ($counts[(int) $week->format('oW')] ?? 0),
                    ];
                });

            $peak = max(1, (int) $weeks->max('value'));

            return $weeks
                ->map(fn (array $week): array => $week + [
                    'percentage' => (int) round($week['value'] / $peak * 100),
                ])
                ->all();
        });
    }

    /**
     * @param  class-string<LostPet|FoundPet|SeenPet>  $model
     * @return Collection<int, array{week: int, total: int}>
     */
    protected function weeklyCounts(string $model, CarbonImmutable $start): Collection
    {
        return $model::query()
            ->selectRaw('YEARWEEK(created_at, 3) as iso_week, COUNT(*) as total')
            ->where('created_at', '>=', $start)
            ->groupBy('iso_week')
            ->get()
            ->map(fn (object $row): array => [
                'week' => (int) $row->iso_week,
                'total' => (int) $row->total,
            ]);
    }

    protected function format(int $value): string
    {
        return number_format($value, 0, ',', '.');
    }
}
