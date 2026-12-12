<?php

namespace App\Services\Reporting;

use App\Models\FormSubmission;
use App\Services\Forms\FormTimingService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Reads the fill-time clock kept by {@see FormTimingService}
 * and turns it into the numbers the admin dashboard shows.
 *
 * Medians rather than averages throughout: one family that left the tab open
 * over lunch would move an average and tell nobody anything.
 */
class FormTimingStatsService
{
    /** @var array<int, int> */
    public const PERIODS = [7, 30, 90];

    /**
     * Order the steps are shown in, matching the wizard itself.
     *
     * @var array<string, string>
     */
    public const STEP_LABELS = [
        'instrucciones' => 'Antes de publicar',
        'mascota' => 'Tu mascota',
        'lugar' => 'Cuándo y dónde',
        'contacto' => 'Contacto',
        'fotos' => 'Fotos',
        'revisar' => 'Revisar',
    ];

    /**
     * @return array{
     *     days: int,
     *     measuringSince: Carbon|null,
     *     since: Carbon|null,
     *     clamped: bool,
     *     total: int,
     *     tracked: int,
     *     coverage: float,
     *     median: int|null,
     *     p90: int|null,
     *     fastest: int|null,
     *     slowest: int|null,
     *     byType: array<int, array{type: string, label: string, count: int, median: int|null, p90: int|null}>,
     *     byDevice: array<int, array{label: string, count: int, median: int|null}>,
     *     daily: array<int, array{day: string, count: int, median: int|null, share: float}>,
     *     steps: array<int, array{step: string, label: string, count: int, median: int|null, p90: int|null, share: float}>,
     *     stepSamples: int
     * }
     */
    public function forPeriod(int $days): array
    {
        $days = in_array($days, self::PERIODS, true) ? $days : 30;
        $measuringSince = $this->measuringSince();
        $periodStart = Carbon::now()->subDays($days)->startOfDay();

        /*
            Everything published before the clock existed would otherwise land
            in the denominator and read as coverage the feature lost, so the
            window never reaches further back than the first measured form —
            and until the first one lands there is nothing to count at all.
        */
        $since = $measuringSince?->max($periodStart);
        $clamped = $since !== null && $since->greaterThan($periodStart);

        $total = $since === null
            ? 0
            : FormSubmission::query()->where('created_at', '>=', $since)->count();

        /** @var Collection<int, FormSubmission> $tracked */
        $tracked = $since === null
            ? collect()
            : FormSubmission::query()
                ->where('created_at', '>=', $since)
                ->whereNotNull('fill_seconds')
                ->get(['id', 'type', 'user_agent', 'fill_seconds', 'step_seconds', 'created_at']);

        $seconds = $tracked->pluck('fill_seconds')->map(fn ($value): int => (int) $value);

        return [
            'days' => $days,
            'measuringSince' => $measuringSince,
            'since' => $since,
            'clamped' => $clamped,
            'total' => $total,
            'tracked' => $tracked->count(),
            'coverage' => $total > 0 ? round($tracked->count() / $total * 100, 1) : 0.0,
            'median' => $this->percentile($seconds, 50),
            'p90' => $this->percentile($seconds, 90),
            'fastest' => $seconds->isEmpty() ? null : (int) $seconds->min(),
            'slowest' => $seconds->isEmpty() ? null : (int) $seconds->max(),
            'byType' => $this->byType($tracked),
            'byDevice' => $this->byDevice($tracked),
            'daily' => $this->daily($tracked),
            'steps' => $this->steps($tracked),
            'stepSamples' => $tracked->filter(fn (FormSubmission $row): bool => ! empty($row->step_seconds))->count(),
        ];
    }

    /**
     * When the clock first ran. Established from the data rather than a
     * configured date, so it stays right through a redeploy or a restore.
     */
    public function measuringSince(): ?Carbon
    {
        $first = FormSubmission::query()->min('form_started_at');

        return $first === null ? null : Carbon::parse($first);
    }

    /**
     * Nearest-rank percentile. With a handful of samples it beats interpolating
     * between two readings that never happened.
     *
     * @param  Collection<int, int>  $values
     */
    public function percentile(Collection $values, int $percentile): ?int
    {
        if ($values->isEmpty()) {
            return null;
        }

        $sorted = $values->sort()->values();
        $rank = (int) ceil($percentile / 100 * $sorted->count());

        return (int) $sorted[max($rank - 1, 0)];
    }

    /**
     * @param  Collection<int, FormSubmission>  $tracked
     * @return array<int, array{type: string, label: string, count: int, median: int|null, p90: int|null}>
     */
    private function byType(Collection $tracked): array
    {
        return $tracked
            ->groupBy('type')
            ->map(function (Collection $rows, string $type): array {
                $seconds = $rows->pluck('fill_seconds')->map(fn ($value): int => (int) $value);

                return [
                    'type' => $type,
                    'label' => $rows->first()->typeLabel(),
                    'count' => $rows->count(),
                    'median' => $this->percentile($seconds, 50),
                    'p90' => $this->percentile($seconds, 90),
                ];
            })
            ->sortByDesc('count')
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, FormSubmission>  $tracked
     * @return array<int, array{label: string, count: int, median: int|null}>
     */
    private function byDevice(Collection $tracked): array
    {
        $buckets = ['Móvil' => [], 'Tablet' => [], 'Escritorio' => [], 'Desconocido' => []];

        foreach ($tracked as $row) {
            $buckets[$this->deviceLabel($row)][] = (int) $row->fill_seconds;
        }

        return collect($buckets)
            ->filter(fn (array $values): bool => $values !== [])
            ->map(fn (array $values, string $label): array => [
                'label' => $label,
                'count' => count($values),
                'median' => $this->percentile(collect($values), 50),
            ])
            ->values()
            ->all();
    }

    private function deviceLabel(FormSubmission $submission): string
    {
        if ($submission->user_agent === null || $submission->user_agent === '') {
            return 'Desconocido';
        }

        $agent = $submission->parsedAgent();

        if ($agent->isTablet()) {
            return 'Tablet';
        }

        if ($agent->isMobile()) {
            return 'Móvil';
        }

        return $agent->isDesktop() ? 'Escritorio' : 'Desconocido';
    }

    /**
     * @param  Collection<int, FormSubmission>  $tracked
     * @return array<int, array{day: string, count: int, median: int|null, share: float}>
     */
    private function daily(Collection $tracked): array
    {
        $rows = $tracked
            ->groupBy(fn (FormSubmission $row): string => $row->created_at->toDateString())
            ->map(fn (Collection $rows, string $day): array => [
                'day' => $day,
                'count' => $rows->count(),
                'median' => $this->percentile(
                    $rows->pluck('fill_seconds')->map(fn ($value): int => (int) $value),
                    50
                ),
            ])
            ->sortKeys()
            ->values()
            ->all();

        return $this->withShare($rows);
    }

    /**
     * Bar widths are worked out here so the view only prints numbers.
     *
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<int, array<string, mixed>>
     */
    private function withShare(array $rows): array
    {
        $max = (int) collect($rows)->max('median');

        return array_map(function (array $row) use ($max): array {
            $row['share'] = $max > 0 ? round(((int) $row['median']) / $max * 100, 1) : 0.0;

            return $row;
        }, $rows);
    }

    /**
     * Per-step times only exist for the wizard forms, and only when the browser
     * reported them, so each step carries its own sample count.
     *
     * @param  Collection<int, FormSubmission>  $tracked
     * @return array<int, array{step: string, label: string, count: int, median: int|null, p90: int|null, share: float}>
     */
    private function steps(Collection $tracked): array
    {
        $tally = [];

        foreach ($tracked as $row) {
            foreach ((array) $row->step_seconds as $step => $seconds) {
                $tally[$step][] = (int) $seconds;
            }
        }

        $rows = collect(self::STEP_LABELS)
            ->filter(fn (string $label, string $step): bool => isset($tally[$step]))
            ->map(fn (string $label, string $step): array => [
                'step' => $step,
                'label' => $label,
                'count' => count($tally[$step]),
                'median' => $this->percentile(collect($tally[$step]), 50),
                'p90' => $this->percentile(collect($tally[$step]), 90),
            ])
            ->values()
            ->all();

        return $this->withShare($rows);
    }
}
