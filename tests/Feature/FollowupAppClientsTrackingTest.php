<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\FollowupAppClientsController;
use App\Http\Controllers\Seguimiento\SeguimientoApiController;
use App\Http\Requests\Seguimiento\ClientHeartbeatRequest;
use App\Models\FollowupAppClient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

#[CoversClass(SeguimientoApiController::class)]
#[CoversClass(FollowupAppClientsController::class)]
#[CoversClass(ClientHeartbeatRequest::class)]
class FollowupAppClientsTrackingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function test_heartbeat_creates_client_record_for_anonymous_user(): void
    {
        $response = $this->postJson(route('api.seguimiento.heartbeat'), [
            'client_id' => 'seg-test-client-1',
            'is_installed' => true,
            'is_subscribed' => true,
            'followed_count' => 2,
            'notifications_enabled' => true,
            'platform' => 'Linux',
            'app_version' => '123456',
        ]);

        $response->assertOk();
        $this->assertDatabaseHas('followup_app_clients', [
            'client_id' => 'seg-test-client-1',
            'user_id' => null,
            'is_installed' => true,
            'is_subscribed' => true,
            'followed_count' => 2,
            'notifications_enabled' => true,
        ]);
    }

    public function test_heartbeat_updates_existing_client_without_creating_duplicates(): void
    {
        $this->postJson(route('api.seguimiento.heartbeat'), [
            'client_id' => 'seg-test-client-2',
            'is_installed' => true,
            'is_subscribed' => true,
            'followed_count' => 1,
            'notifications_enabled' => false,
        ])->assertOk();

        $initial = FollowupAppClient::query()->where('client_id', 'seg-test-client-2')->firstOrFail();
        $initialSubscribedAt = $initial->subscribed_at;

        $this->postJson(route('api.seguimiento.heartbeat'), [
            'client_id' => 'seg-test-client-2',
            'is_installed' => true,
            'is_subscribed' => false,
            'followed_count' => 0,
            'notifications_enabled' => true,
        ])->assertOk();

        $this->assertDatabaseCount('followup_app_clients', 1);
        $this->assertDatabaseHas('followup_app_clients', [
            'client_id' => 'seg-test-client-2',
            'is_subscribed' => false,
            'followed_count' => 0,
            'notifications_enabled' => true,
        ]);

        $updated = FollowupAppClient::query()->where('client_id', 'seg-test-client-2')->firstOrFail();
        $this->assertNotNull($updated->installed_at);
        $this->assertEquals($initialSubscribedAt?->toIso8601String(), $updated->subscribed_at?->toIso8601String());
    }

    public function test_heartbeat_links_client_with_authenticated_user(): void
    {
        /** @var User $user */
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson(route('api.seguimiento.heartbeat'), [
            'client_id' => 'seg-test-client-3',
            'is_installed' => false,
            'is_subscribed' => true,
            'followed_count' => 3,
            'notifications_enabled' => true,
        ]);

        $response->assertOk();
        $this->assertDatabaseHas('followup_app_clients', [
            'client_id' => 'seg-test-client-3',
            'user_id' => $user->id,
        ]);
    }

    public function test_admin_panel_requires_system_permission(): void
    {
        /** @var User $user */
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)
            ->get(route('admin.followup-app-clients.index'))
            ->assertForbidden();
    }

    public function test_admin_panel_shows_metrics_for_system_permission(): void
    {
        /** @var User $user */
        $user = User::factory()->create(['email_verified_at' => now()]);
        Permission::firstOrCreate(['name' => 'system']);
        $user->givePermissionTo('system');

        FollowupAppClient::factory()->create([
            'client_id' => 'seg-panel-1',
            'is_installed' => true,
            'is_subscribed' => true,
            'last_seen_at' => now()->subDay(),
        ]);
        FollowupAppClient::factory()->create([
            'client_id' => 'seg-panel-2',
            'is_installed' => true,
            'is_subscribed' => false,
            'last_seen_at' => now()->subDay(),
        ]);
        FollowupAppClient::factory()->create([
            'client_id' => 'seg-panel-3',
            'is_installed' => false,
            'is_subscribed' => false,
            'last_seen_at' => now()->subDays(120),
        ]);

        $response = $this->actingAs($user)
            ->get(route('admin.followup-app-clients.index', ['days' => 30]));

        $response->assertOk();
        $response->assertSee('Instaladas');
        $response->assertSee('Suscriptas');
        $response->assertSee('seg-panel-1');
    }
}
