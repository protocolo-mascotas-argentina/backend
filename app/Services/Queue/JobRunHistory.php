<?php

namespace App\Services\Queue;

use App\Enums\JobRunStatus;
use App\Models\JobRun;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Read side of `job_runs` for the admin: one line per job class with its last
 * run, last success and last failure, the history of one class, and the
 * attempts behind a given failed job.
 */
class JobRunHistory
{
    public const RUNS_PER_PAGE = 50;

    /**
     * Jobs whose last run failed or was interrupted come first, then the most
     * recently run.
     *
     * @return Collection<int, array{
     *     job: string,
     *     shortJob: string,
     *     lastRun: JobRun,
     *     lastSucceededAt: ?Carbon,
     *     lastFailedAt: ?Carbon,
     *     runs24h: int,
     *     failed24h: int,
     *     runs7d: int,
     *     failed7d: int,
     *     avgDuration7d: string,
     * }>
     */
    public function summary(): Collection
    {
        $dayAgo = now()->subDay();
        $weekAgo = now()->subWeek();
        $failed = JobRunStatus::Failed->value;

        $stats = JobRun::query()
            ->toBase()
            ->select('job')
            ->selectRaw('max(case when status = ? then started_at end) as last_succeeded_at', [JobRunStatus::Succeeded->value])
            ->selectRaw('max(case when status = ? then started_at end) as last_failed_at', [$failed])
            ->selectRaw('sum(case when started_at >= ? then 1 else 0 end) as runs_24h', [$dayAgo])
            ->selectRaw('sum(case when started_at >= ? and status = ? then 1 else 0 end) as failed_24h', [$dayAgo, $failed])
            ->selectRaw('sum(case when started_at >= ? then 1 else 0 end) as runs_7d', [$weekAgo])
            ->selectRaw('sum(case when started_at >= ? and status = ? then 1 else 0 end) as failed_7d', [$weekAgo, $failed])
            ->selectRaw('avg(case when started_at >= ? then duration_ms end) as avg_duration_ms_7d', [$weekAgo])
            ->groupBy('job')
            ->get()
            ->keyBy('job');

        return $this->latestRuns()
            ->map(function (JobRun $lastRun) use ($stats) {
                $row = $stats->get($lastRun->job);

                return [
                    'job' => $lastRun->job,
                    'shortJob' => $lastRun->shortJob(),
                    'lastRun' => $lastRun,
                    'lastSucceededAt' => $row?->last_succeeded_at ? Carbon::parse($row->last_succeeded_at) : null,
                    'lastFailedAt' => $row?->last_failed_at ? Carbon::parse($row->last_failed_at) : null,
                    'runs24h' => (int) ($row->runs_24h ?? 0),
                    'failed24h' => (int) ($row->failed_24h ?? 0),
                    'runs7d' => (int) ($row->runs_7d ?? 0),
                    'failed7d' => (int) ($row->failed_7d ?? 0),
                    'avgDuration7d' => JobRun::formatDuration(isset($row->avg_duration_ms_7d) ? (int) round((float) $row->avg_duration_ms_7d) : null),
                ];
            })
            ->sortBy([
                fn (array $a, array $b) => $this->needsAttention($b['lastRun']) <=> $this->needsAttention($a['lastRun']),
                fn (array $a, array $b) => $b['lastRun']->started_at <=> $a['lastRun']->started_at,
            ])
            ->values();
    }

    /**
     * The last run of each job class, keyed by class.
     *
     * @param  array<int, string>|null  $jobs  null for every class
     * @return Collection<string, JobRun>
     */
    public function latestRuns(?array $jobs = null): Collection
    {
        if ($jobs === []) {
            return collect();
        }

        $latestIds = JobRun::query()
            ->selectRaw('max(id)')
            ->when($jobs !== null, fn ($query) => $query->whereIn('job', $jobs))
            ->groupBy('job');

        return JobRun::query()
            ->whereIn('id', $latestIds)
            ->get()
            ->keyBy('job');
    }

    /**
     * @return Paginator<int, JobRun>
     */
    public function runs(string $job, ?JobRunStatus $status = null): Paginator
    {
        return JobRun::query()
            ->where('job', $job)
            ->when($status !== null, fn ($query) => $query->where('status', $status))
            ->orderByDesc('started_at')
            ->orderByDesc('id')
            ->simplePaginate(self::RUNS_PER_PAGE)
            ->withQueryString();
    }

    /**
     * Every recorded attempt of one dispatched job.
     *
     * @return Collection<int, JobRun>
     */
    public function attemptsOf(string $uuid): Collection
    {
        return JobRun::query()
            ->where('uuid', $uuid)
            ->orderBy('id')
            ->get();
    }

    private function needsAttention(JobRun $run): bool
    {
        return in_array($run->status, [JobRunStatus::Failed, JobRunStatus::Interrupted], true);
    }
}
