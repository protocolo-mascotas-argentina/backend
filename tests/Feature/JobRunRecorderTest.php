<?php

namespace Tests\Feature;

use App\Enums\JobRunStatus;
use App\Models\JobRun;
use App\Services\Queue\JobRunRecorder;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Jobs\SyncJob;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\CoversClass;
use RuntimeException;
use Tests\TestCase;

#[CoversClass(JobRunRecorder::class)]
#[CoversClass(JobRun::class)]
class JobRunRecorderTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_successful_job_is_recorded_as_succeeded(): void
    {
        RecordedSucceedingJob::dispatch();

        $run = JobRun::query()->sole();
        $this->assertSame(RecordedSucceedingJob::class, $run->job);
        $this->assertSame(JobRunStatus::Succeeded, $run->status);
        $this->assertSame('sync', $run->connection);
        $this->assertSame(1, $run->attempt);
        $this->assertNotNull($run->uuid);
        $this->assertNotNull($run->finished_at);
        $this->assertNotNull($run->duration_ms);
        $this->assertNull($run->exception);
    }

    public function test_a_throwing_job_is_recorded_as_failed_with_its_exception(): void
    {
        try {
            RecordedThrowingJob::dispatch();
            $this->fail('The job should have thrown.');
        } catch (RuntimeException) {
        }

        $run = JobRun::query()->sole();
        $this->assertSame(JobRunStatus::Failed, $run->status);
        $this->assertStringStartsWith('RuntimeException: geocoder down', $run->exception);
        $this->assertSame('RuntimeException: geocoder down', $run->exceptionHeadline());
        $this->assertNotNull($run->duration_ms);
    }

    public function test_a_job_that_fails_itself_is_recorded_as_failed(): void
    {
        RecordedSelfFailingJob::dispatch();

        $run = JobRun::query()->sole();
        $this->assertSame(JobRunStatus::Failed, $run->status);
        $this->assertStringContainsString('no photo to compare', $run->exception);
    }

    public function test_a_job_that_releases_itself_is_recorded_as_released(): void
    {
        RecordedReleasingJob::dispatch();

        $this->assertSame(JobRunStatus::Released, JobRun::query()->sole()->status);
    }

    public function test_each_run_of_a_job_gets_its_own_row(): void
    {
        RecordedSucceedingJob::dispatch();
        RecordedSucceedingJob::dispatch();

        $this->assertSame(2, JobRun::query()->where('job', RecordedSucceedingJob::class)->count());
    }

    public function test_a_new_attempt_marks_a_run_left_running_as_interrupted(): void
    {
        $job = $this->syncJob();
        $stale = JobRun::factory()->running()->create(['uuid' => $job->uuid(), 'job' => $job->resolveName()]);

        app(JobRunRecorder::class)->started(new JobProcessing('sync', $job));

        $this->assertSame(JobRunStatus::Interrupted, $stale->fresh()->status);
        $this->assertSame(JobRunStatus::Running, JobRun::query()->latest('id')->first()->status);
    }

    public function test_a_failure_reported_by_another_worker_closes_the_running_row(): void
    {
        $job = $this->syncJob();
        $running = JobRun::factory()->running()->create(['uuid' => $job->uuid(), 'job' => $job->resolveName()]);

        app(JobRunRecorder::class)->failed(new JobFailed('database', $job, new RuntimeException('max attempts')));

        $running->refresh();
        $this->assertSame(JobRunStatus::Failed, $running->status);
        $this->assertStringContainsString('max attempts', $running->exception);
        $this->assertSame(1, JobRun::query()->count());
    }

    public function test_a_failure_with_no_recorded_start_is_recorded_on_its_own(): void
    {
        $job = $this->syncJob();

        app(JobRunRecorder::class)->failed(new JobFailed('database', $job, new RuntimeException('timed out')));

        $run = JobRun::query()->sole();
        $this->assertSame(JobRunStatus::Failed, $run->status);
        $this->assertSame($job->uuid(), $run->uuid);
        $this->assertSame('App\\Jobs\\OrphanJob', $run->job);
        $this->assertSame('database', $run->connection);
    }

    public function test_runs_older_than_the_retention_are_pruned(): void
    {
        $old = JobRun::factory()->create(['started_at' => now()->subDays(JobRun::RETENTION_DAYS + 1)]);
        $recent = JobRun::factory()->create(['started_at' => now()->subDays(JobRun::RETENTION_DAYS - 1)]);

        $this->artisan('model:prune', ['--model' => [JobRun::class]])->assertSuccessful();

        $this->assertModelMissing($old);
        $this->assertModelExists($recent);
    }

    public function test_duration_is_formatted_for_people(): void
    {
        $this->assertSame('—', JobRun::formatDuration(null));
        $this->assertSame('250 ms', JobRun::formatDuration(250));
        $this->assertSame('1,50 s', JobRun::formatDuration(1500));
    }

    private function syncJob(): SyncJob
    {
        return new SyncJob(app(), json_encode([
            'uuid' => (string) Str::uuid(),
            'displayName' => 'App\\Jobs\\OrphanJob',
            'job' => 'Illuminate\\Queue\\CallQueuedHandler@call',
            'data' => [],
        ]), 'sync', 'default');
    }
}

class RecordedSucceedingJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public function handle(): void {}
}

class RecordedThrowingJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public function handle(): void
    {
        throw new RuntimeException('geocoder down');
    }
}

class RecordedSelfFailingJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public function handle(): void
    {
        $this->fail(new RuntimeException('no photo to compare'));
    }
}

class RecordedReleasingJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public function handle(): void
    {
        $this->release(60);
    }
}
