<?php

namespace Tests\Feature\Admin;

use App\Http\Controllers\Admin\FailedJobsController;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(FailedJobsController::class)]
class FailedJobsControllerTest extends TestCase
{
    use DatabaseTransactions;

    private function createUserWithSystemPermission(): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        Permission::firstOrCreate(['name' => 'system']);
        $user->givePermissionTo('system');

        return $user;
    }

    private function insertFailedJob(array $overrides = []): int
    {
        return DB::table('failed_jobs')->insertGetId(array_merge([
            'uuid' => fake()->uuid(),
            'connection' => 'database',
            'queue' => 'default',
            'payload' => json_encode(['displayName' => 'App\\Jobs\\TestJob', 'data' => []]),
            'exception' => 'RuntimeException: Something went wrong in /app/Jobs/TestJob.php:42',
            'failed_at' => now(),
        ], $overrides));
    }

    public function test_guest_cannot_access_failed_jobs(): void
    {
        $response = $this->get(route('admin.system.failed-jobs.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_user_without_permission_cannot_access_failed_jobs(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $response = $this->actingAs($user)->get(route('admin.system.failed-jobs.index'));

        $response->assertForbidden();
    }

    public function test_authorized_user_can_view_failed_jobs_index(): void
    {
        $user = $this->createUserWithSystemPermission();
        $jobId = $this->insertFailedJob();

        $response = $this->actingAs($user)->get(route('admin.system.failed-jobs.index'));

        $response->assertOk();
        $response->assertSee('Jobs Fallidos');
        $response->assertSee('TestJob');
    }

    public function test_index_shows_empty_state_when_no_failed_jobs(): void
    {
        $user = $this->createUserWithSystemPermission();
        DB::table('failed_jobs')->delete();

        $response = $this->actingAs($user)->get(route('admin.system.failed-jobs.index'));

        $response->assertOk();
        $response->assertSee('Sin jobs fallidos');
    }

    public function test_authorized_user_can_view_failed_job_detail(): void
    {
        $user = $this->createUserWithSystemPermission();
        $jobId = $this->insertFailedJob();

        $response = $this->actingAs($user)->get(route('admin.system.failed-jobs.show', $jobId));

        $response->assertOk();
        $response->assertSee('Job Fallido #'.$jobId);
        $response->assertSee('RuntimeException');
    }

    public function test_show_returns_404_for_nonexistent_job(): void
    {
        $user = $this->createUserWithSystemPermission();

        $response = $this->actingAs($user)->get(route('admin.system.failed-jobs.show', 99999));

        $response->assertNotFound();
    }

    public function test_authorized_user_can_delete_single_failed_job(): void
    {
        $user = $this->createUserWithSystemPermission();
        $jobId = $this->insertFailedJob();

        $response = $this->actingAs($user)->delete(route('admin.system.failed-jobs.destroy', $jobId));

        $response->assertRedirect(route('admin.system.failed-jobs.index'));
        $response->assertSessionHas('success');
        $this->assertDatabaseMissing('failed_jobs', ['id' => $jobId]);
    }

    public function test_authorized_user_can_clear_all_failed_jobs(): void
    {
        $user = $this->createUserWithSystemPermission();
        $this->insertFailedJob();
        $this->insertFailedJob();

        $response = $this->actingAs($user)->delete(route('admin.system.failed-jobs.destroy-all'));

        $response->assertRedirect(route('admin.system.failed-jobs.index'));
        $response->assertSessionHas('success');
        $this->assertEquals(0, DB::table('failed_jobs')->count());
    }

    public function test_user_without_permission_cannot_delete_failed_job(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $jobId = $this->insertFailedJob();

        $response = $this->actingAs($user)->delete(route('admin.system.failed-jobs.destroy', $jobId));

        $response->assertForbidden();
        $this->assertDatabaseHas('failed_jobs', ['id' => $jobId]);
    }
}
