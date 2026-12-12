<?php

namespace App\Services\Queue;

use App\Enums\JobRunStatus;
use App\Models\JobRun;
use Illuminate\Contracts\Queue\Job;
use Illuminate\Queue\Events\JobAttempted;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Support\Str;
use Throwable;

/**
 * Turns the queue events into one `job_runs` row per attempt: JobProcessing
 * opens it, JobAttempted (fired last, by the worker and the sync queue alike)
 * closes it.
 *
 * Bound as a singleton: a worker handles the start and end of an attempt in
 * the same process, so the open row id is kept in memory. A JobFailed with no
 * open row (a worker that died, failed by the next one for exceeding its
 * attempts) falls back to the last running row of that uuid, or records the
 * failure on its own.
 *
 * Recording must never break a job, so every write is rescued and reported.
 */
class JobRunRecorder
{
    private const EXCEPTION_MAX_LENGTH = 4000;

    /** @var array<string, array{id: int, started: float, exception: ?Throwable}> */
    private array $openRuns = [];

    public function started(JobProcessing $event): void
    {
        rescue(function () use ($event) {
            $job = $event->job;
            $uuid = $job->uuid();

            if ($uuid !== null) {
                JobRun::query()
                    ->where('uuid', $uuid)
                    ->where('status', JobRunStatus::Running)
                    ->update(['status' => JobRunStatus::Interrupted, 'finished_at' => now()]);
            }

            $run = JobRun::query()->create($this->identify($job, $event->connectionName) + [
                'status' => JobRunStatus::Running,
                'started_at' => now(),
            ]);

            $this->openRuns[$this->key($job)] = [
                'id' => $run->id,
                'started' => microtime(true),
                'exception' => null,
            ];
        });
    }

    public function attempted(JobAttempted $event): void
    {
        $job = $event->job;
        $key = $this->key($job);
        $open = $this->openRuns[$key] ?? null;

        if ($open === null) {
            return;
        }

        unset($this->openRuns[$key]);

        $exception = $event->exception ?? $open['exception'];

        $status = match (true) {
            $job->hasFailed() => JobRunStatus::Failed,
            $exception !== null, $job->isReleased() => JobRunStatus::Released,
            default => JobRunStatus::Succeeded,
        };

        rescue(fn () => JobRun::query()->whereKey($open['id'])->update([
            'status' => $status,
            'finished_at' => now(),
            'duration_ms' => (int) round((microtime(true) - $open['started']) * 1000),
            'peak_memory_mb' => (int) round(memory_get_peak_usage(true) / 1048576),
            'exception' => $exception === null ? null : $this->describe($exception),
        ]));
    }

    public function failed(JobFailed $event): void
    {
        $job = $event->job;
        $key = $this->key($job);

        if (isset($this->openRuns[$key])) {
            $this->openRuns[$key]['exception'] = $event->exception;

            return;
        }

        rescue(function () use ($event, $job) {
            $attributes = [
                'status' => JobRunStatus::Failed,
                'finished_at' => now(),
                'exception' => $this->describe($event->exception),
            ];

            $run = $job->uuid() === null ? null : JobRun::query()
                ->where('uuid', $job->uuid())
                ->where('status', JobRunStatus::Running)
                ->latest('id')
                ->first();

            if ($run !== null) {
                $run->update($attributes);

                return;
            }

            JobRun::query()->create($attributes + $this->identify($job, $event->connectionName) + [
                'started_at' => now(),
            ]);
        });
    }

    /**
     * @return array{uuid: ?string, job: string, connection: string, queue: ?string, attempt: int}
     */
    private function identify(Job $job, string $connectionName): array
    {
        return [
            'uuid' => $job->uuid(),
            'job' => Str::limit($job->resolveName(), 255, ''),
            'connection' => $connectionName,
            'queue' => $job->getQueue(),
            'attempt' => max(1, $job->attempts()),
        ];
    }

    private function key(Job $job): string
    {
        return ($job->uuid() ?? $job->getJobId()).':'.$job->attempts();
    }

    private function describe(Throwable $exception): string
    {
        $description = get_class($exception).': '.$exception->getMessage()
            ."\n".$exception->getFile().':'.$exception->getLine();

        return Str::limit($description, self::EXCEPTION_MAX_LENGTH);
    }
}
