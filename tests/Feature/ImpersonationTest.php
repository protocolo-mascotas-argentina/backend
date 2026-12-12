<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\ImpersonationController;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

#[CoversClass(ImpersonationController::class)]
class ImpersonationTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->rootRole = Role::create(['name' => 'root']);
        $this->adminRole = Role::create(['name' => 'admin']);

        $this->impersonatePermission = Permission::create(['name' => 'impersonate users']);

        $this->rootRole->givePermissionTo($this->impersonatePermission);
    }

    public function test_root_user_can_impersonate_another_user(): void
    {
        $rootUser = User::factory()->create();
        $rootUser->assignRole($this->rootRole);

        $targetUser = User::factory()->create();

        $response = $this->actingAs($rootUser)
            ->post(route('admin.users.impersonate', $targetUser));

        $response->assertRedirect(route('dashboard'));
        $response->assertSessionHas('success');

        $this->assertEquals($targetUser->id, auth()->id());

        $this->assertNotNull(session('impersonate'));
        $this->assertEquals($rootUser->id, session('impersonate.impersonator_id'));
        $this->assertEquals($targetUser->id, session('impersonate.impersonated_id'));
    }

    public function test_non_root_user_cannot_impersonate(): void
    {
        $regularUser = User::factory()->create();
        $targetUser = User::factory()->create();

        $response = $this->actingAs($regularUser)
            ->post(route('admin.users.impersonate', $targetUser));

        $response->assertStatus(403);
    }

    public function test_user_cannot_impersonate_themselves(): void
    {
        $rootUser = User::factory()->create();
        $rootUser->assignRole($this->rootRole);

        $response = $this->actingAs($rootUser)
            ->post(route('admin.users.impersonate', $rootUser));

        $response->assertRedirect();
        $response->assertSessionHas('error');
    }

    public function test_root_user_cannot_impersonate_another_root_user(): void
    {
        $rootUser1 = User::factory()->create();
        $rootUser1->assignRole($this->rootRole);

        $rootUser2 = User::factory()->create();
        $rootUser2->assignRole($this->rootRole);

        $response = $this->actingAs($rootUser1)
            ->post(route('admin.users.impersonate', $rootUser2));

        $response->assertRedirect();
        $response->assertSessionHas('error');
    }

    public function test_stopping_impersonation_returns_to_original_user(): void
    {
        $rootUser = User::factory()->create();
        $rootUser->assignRole($this->rootRole);

        $targetUser = User::factory()->create();

        $this->actingAs($rootUser)
            ->post(route('admin.users.impersonate', $targetUser));

        $this->assertEquals($targetUser->id, auth()->id());

        $response = $this->post(route('admin.impersonate.stop'));

        $response->assertRedirect(route('admin.users.index'));
        $response->assertSessionHas('success');

        $this->assertEquals($rootUser->id, auth()->id());

        $this->assertNull(session('impersonate'));
    }

    public function test_impersonation_start_is_logged(): void
    {
        Log::spy();

        $rootUser = User::factory()->create(['name' => 'Root User']);
        $rootUser->assignRole($this->rootRole);

        $targetUser = User::factory()->create(['name' => 'Target User']);

        $this->actingAs($rootUser)
            ->post(route('admin.users.impersonate', $targetUser));

        Log::shouldHaveReceived('info')
            ->with('User impersonation started', \Mockery::on(function ($context) use ($rootUser, $targetUser) {
                return $context['impersonator_id'] === $rootUser->id
                    && $context['impersonated_id'] === $targetUser->id
                    && isset($context['ip_address'])
                    && isset($context['user_agent']);
            }));
    }

    public function test_impersonation_stop_is_logged(): void
    {
        Log::spy();

        $rootUser = User::factory()->create(['name' => 'Root User']);
        $rootUser->assignRole($this->rootRole);

        $targetUser = User::factory()->create(['name' => 'Target User']);

        $this->actingAs($rootUser)
            ->post(route('admin.users.impersonate', $targetUser));

        $this->post(route('admin.impersonate.stop'));

        Log::shouldHaveReceived('info')
            ->with('User impersonation stopped', \Mockery::on(function ($context) use ($rootUser, $targetUser) {
                return $context['impersonator_id'] === $rootUser->id
                    && $context['impersonated_id'] === $targetUser->id
                    && isset($context['duration_seconds'])
                    && isset($context['ip_address'])
                    && isset($context['user_agent']);
            }));
    }
}
