<?php

namespace Tests\Feature;

use App\Enums\WebSightingStatus;
use App\Http\Controllers\Admin\WebSightingsController;
use App\Models\User;
use App\Models\WebSighting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(WebSightingsController::class)]
class AdminWebSightingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Permission::create(['name' => 'manage posts']);
    }

    public function test_guest_is_redirected(): void
    {
        $this->get(route('admin.web-sightings.index'))
            ->assertRedirect(route('login'));
    }

    public function test_a_verified_user_without_the_permission_cannot_view_the_index(): void
    {
        WebSighting::factory()->count(2)->create();

        $this->actingAs(User::factory()->create(['email_verified_at' => now()]))
            ->get(route('admin.web-sightings.index'))
            ->assertForbidden();
    }

    public function test_a_manager_can_view_the_index(): void
    {
        WebSighting::factory()->count(2)->create();

        $this->actingAs($this->manager())
            ->get(route('admin.web-sightings.index'))
            ->assertOk()
            ->assertViewIs('admin.web-sightings.index');
    }

    public function test_the_index_reports_counters_and_a_safe_page_size(): void
    {
        WebSighting::factory()->create();

        $response = $this->actingAs($this->manager())
            ->get(route('admin.web-sightings.index', ['per_page' => 7]));

        $response->assertOk();
        $this->assertSame(1, $response->viewData('stats')['pending']);
        $this->assertSame(20, $response->viewData('perPage'));
    }

    public function test_user_without_permission_cannot_confirm(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $sighting = WebSighting::factory()->create();

        $this->actingAs($user)
            ->post(route('admin.web-sightings.confirm', $sighting))
            ->assertForbidden();

        $this->assertSame(WebSightingStatus::Pending, $sighting->fresh()->status);
    }

    public function test_admin_can_confirm_a_candidate(): void
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->givePermissionTo('manage posts');
        $sighting = WebSighting::factory()->create();

        $this->actingAs($admin)
            ->post(route('admin.web-sightings.confirm', $sighting))
            ->assertRedirect();

        $fresh = $sighting->fresh();
        $this->assertSame(WebSightingStatus::Confirmed, $fresh->status);
        $this->assertSame($admin->id, $fresh->reviewed_by);
        $this->assertNotNull($fresh->reviewed_at);
    }

    public function test_admin_can_reject_a_candidate(): void
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->givePermissionTo('manage posts');
        $sighting = WebSighting::factory()->create();

        $this->actingAs($admin)
            ->post(route('admin.web-sightings.reject', $sighting))
            ->assertRedirect();

        $this->assertSame(WebSightingStatus::Rejected, $sighting->fresh()->status);
    }

    private function manager(): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->givePermissionTo('manage posts');

        return $user;
    }
}
