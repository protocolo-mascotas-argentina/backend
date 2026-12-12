<?php

namespace Tests\Feature;

use App\Enums\JobRunStatus;
use App\Http\Controllers\Admin\FailedJobsController;
use App\Http\Controllers\Admin\JobRunsController;
use App\Models\JobRun;
use App\Models\User;
use App\Services\Queue\JobRunHistory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(JobRunsController::class)]
#[CoversClass(FailedJobsController::class)]
#[CoversClass(JobRunHistory::class)]
class AdminJobRunsTest extends TestCase
{
    use RefreshDatabase;

    private const MAIL_JOB = 'App\\Jobs\\SendMailJob';

    private const SCAN_JOB = 'App\\Jobs\\ScanComparisonsJob';

    protected function setUp(): void
    {
        parent::setUp();

        Permission::findOrCreate('system');
    }

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->givePermissionTo('system');

        return $admin;
    }

    public function test_guest_is_redirected(): void
    {
        $this->get(route('admin.system.job-runs.index'))->assertRedirect();
    }

    public function test_user_without_system_permission_is_forbidden(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('admin.system.job-runs.index'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.system.job-runs.show', ['job' => self::MAIL_JOB]))->assertForbidden();
    }

    public function test_index_shows_last_run_last_success_and_last_failure_per_job(): void
    {
        JobRun::factory()->forJob(self::MAIL_JOB)->create(['started_at' => now()->subDays(3)]);
        JobRun::factory()->forJob(self::MAIL_JOB)->failed()->create(['started_at' => now()->subHours(2)]);
        JobRun::factory()->forJob(self::MAIL_JOB)->create(['started_at' => now()->subHour()]);
        JobRun::factory()->forJob(self::SCAN_JOB)->create(['started_at' => now()->subMinutes(5), 'duration_ms' => 1500]);

        $response = $this->actingAs($this->admin())->get(route('admin.system.job-runs.index'));

        $response->assertOk();
        $response->assertSee('SendMailJob');
        $response->assertSee('ScanComparisonsJob');

        $mail = $response->viewData('jobs')->firstWhere('job', self::MAIL_JOB);
        $this->assertSame(JobRunStatus::Succeeded, $mail['lastRun']->status);
        $this->assertTrue($mail['lastSucceededAt']->isSameMinute(now()->subHour()));
        $this->assertTrue($mail['lastFailedAt']->isSameMinute(now()->subHours(2)));
        $this->assertSame(2, $mail['runs24h']);
        $this->assertSame(1, $mail['failed24h']);
        $this->assertSame(3, $mail['runs7d']);
        $this->assertSame(1, $mail['failed7d']);

        $scan = $response->viewData('jobs')->firstWhere('job', self::SCAN_JOB);
        $this->assertNull($scan['lastFailedAt']);
        $this->assertSame('1,50 s', $scan['avgDuration7d']);
    }

    public function test_jobs_whose_last_run_failed_are_listed_first(): void
    {
        JobRun::factory()->forJob(self::MAIL_JOB)->failed()->create(['started_at' => now()->subDay()]);
        JobRun::factory()->forJob(self::SCAN_JOB)->create(['started_at' => now()->subMinute()]);

        $jobs = $this->actingAs($this->admin())
            ->get(route('admin.system.job-runs.index'))
            ->viewData('jobs');

        $this->assertSame([self::MAIL_JOB, self::SCAN_JOB], $jobs->pluck('job')->all());
    }

    public function test_index_handles_no_runs(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.system.job-runs.index'))
            ->assertOk()
            ->assertSee('Sin ejecuciones registradas');
    }

    public function test_history_lists_the_runs_of_one_job_newest_first(): void
    {
        $older = JobRun::factory()->forJob(self::MAIL_JOB)->failed('RuntimeException: smtp refused')->create(['started_at' => now()->subHours(2)]);
        $newer = JobRun::factory()->forJob(self::MAIL_JOB)->create(['started_at' => now()->subHour()]);
        JobRun::factory()->forJob(self::SCAN_JOB)->create();

        $response = $this->actingAs($this->admin())->get(route('admin.system.job-runs.show', ['job' => self::MAIL_JOB]));

        $response->assertOk();
        $response->assertSee('RuntimeException: smtp refused');
        $this->assertSame([$newer->id, $older->id], collect($response->viewData('runs')->items())->pluck('id')->all());
    }

    public function test_history_filters_by_status(): void
    {
        $failed = JobRun::factory()->forJob(self::MAIL_JOB)->failed()->create();
        JobRun::factory()->forJob(self::MAIL_JOB)->create();

        $response = $this->actingAs($this->admin())->get(route('admin.system.job-runs.show', [
            'job' => self::MAIL_JOB,
            'status' => JobRunStatus::Failed->value,
        ]));

        $response->assertOk();
        $this->assertSame([$failed->id], collect($response->viewData('runs')->items())->pluck('id')->all());
    }

    public function test_history_ignores_an_unknown_status_and_needs_a_job(): void
    {
        JobRun::factory()->forJob(self::MAIL_JOB)->count(2)->create();

        $response = $this->actingAs($this->admin())->get(route('admin.system.job-runs.show', ['job' => self::MAIL_JOB, 'status' => 'bogus']));
        $response->assertOk();
        $this->assertCount(2, $response->viewData('runs')->items());

        $this->actingAs($this->admin())->get(route('admin.system.job-runs.show'))->assertNotFound();
    }

    public function test_failed_jobs_list_shows_the_last_run_of_each_failed_job(): void
    {
        $this->insertFailedJob(self::MAIL_JOB, (string) Str::uuid());
        JobRun::factory()->forJob(self::MAIL_JOB)->create(['started_at' => now()->subMinutes(10)]);

        $response = $this->actingAs($this->admin())->get(route('admin.system.failed-jobs.index'));

        $response->assertOk();
        $response->assertSee('Última ejecución');
        $response->assertSee(route('admin.system.job-runs.show', ['job' => self::MAIL_JOB]), false);
        $this->assertSame(JobRunStatus::Succeeded, $response->viewData('latestRuns')->get(self::MAIL_JOB)->status);
    }

    public function test_failed_job_detail_shows_its_attempts_and_the_last_run(): void
    {
        $uuid = (string) Str::uuid();
        $id = $this->insertFailedJob(self::MAIL_JOB, $uuid);
        JobRun::factory()->forJob(self::MAIL_JOB)->create(['uuid' => $uuid, 'attempt' => 1, 'status' => JobRunStatus::Released, 'exception' => 'RuntimeException: first try']);
        JobRun::factory()->forJob(self::MAIL_JOB)->failed('RuntimeException: second try')->create(['uuid' => $uuid, 'attempt' => 2]);
        JobRun::factory()->forJob(self::MAIL_JOB)->create(['started_at' => now()]);

        $response = $this->actingAs($this->admin())->get(route('admin.system.failed-jobs.show', $id));

        $response->assertOk();
        $response->assertSee('Intentos');
        $response->assertSee('RuntimeException: first try');
        $response->assertSee('RuntimeException: second try');
        $this->assertCount(2, $response->viewData('attempts'));
        $this->assertSame(JobRunStatus::Succeeded, $response->viewData('lastRun')->status);
    }

    private function insertFailedJob(string $job, string $uuid): int
    {
        return DB::table('failed_jobs')->insertGetId([
            'uuid' => $uuid,
            'connection' => 'database',
            'queue' => 'default',
            'payload' => json_encode(['uuid' => $uuid, 'displayName' => $job]),
            'exception' => "RuntimeException: boom\n#0 trace",
            'failed_at' => now(),
        ]);
    }
}
