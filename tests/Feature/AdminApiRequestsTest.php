<?php

namespace Tests\Feature;

use App\Enums\ApiSurface;
use App\Http\Controllers\Admin\ApiRequestsController;
use App\Models\ApiRequest;
use App\Models\ApiRequestDaily;
use App\Models\ExchangePartner;
use App\Models\User;
use App\Services\ApiMonitor\ApiTraffic;
use App\Settings\ApiMonitorSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(ApiRequestsController::class)]
#[CoversClass(ApiTraffic::class)]
class AdminApiRequestsTest extends TestCase
{
    use RefreshDatabase;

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

    public function test_guests_are_redirected_and_staff_without_system_are_forbidden(): void
    {
        $logged = ApiRequest::factory()->create();

        $this->get(route('admin.system.api.index'))->assertRedirect();

        $user = User::factory()->create();
        $this->actingAs($user)->get(route('admin.system.api.index'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.system.api.requests'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.system.api.show', $logged))->assertForbidden();
        $this->actingAs($user)->put(route('admin.system.api.settings'), [])->assertForbidden();
    }

    public function test_the_overview_shows_health_per_surface_and_the_top_lists(): void
    {
        $partner = ExchangePartner::factory()->active()->create(['name' => 'Huellitas Perdidas']);

        ApiRequest::factory()->count(3)->create(['ip' => '203.0.113.9', 'created_at' => now()->subHour()]);
        ApiRequest::factory()->status(500)->create(['route' => 'api.v1.pets.show', 'duration_ms' => 9000, 'created_at' => now()->subHour()]);
        ApiRequest::factory()->forPartner($partner)->status(403)->create(['created_at' => now()->subHour()]);
        ApiRequest::factory()->status(429)->create(['ip' => '198.51.100.7', 'created_at' => now()->subHour()]);
        ApiRequest::factory()->create(['created_at' => now()->subDays(3)]);
        ApiRequestDaily::query()->create(['day' => now()->subDays(2)->toDateString(), 'surface' => ApiSurface::PublicApi, 'route' => 'api.v1.pets.index', 'status_class' => '2xx', 'requests' => 40, 'p50_ms' => 10, 'p95_ms' => 20, 'max_ms' => 30, 'callers' => 3]);

        $response = $this->actingAs($this->admin())->get(route('admin.system.api.index'))->assertOk();

        $surfaces = $response->viewData('surfaces');
        $this->assertSame(5, $surfaces['public_api']['requests']);
        $this->assertSame(1, $surfaces['public_api']['server_errors']);
        $this->assertSame(1, $surfaces['public_api']['throttled']);
        $this->assertSame(1, $surfaces['meidam']['rejected']);

        $this->assertSame(40, $response->viewData('trend')[27]['total']);
        $this->assertSame(6, $response->viewData('trend')->last()['total']);

        $response->assertSee('api.v1.pets.show')
            ->assertSee('203.0.113.9')
            ->assertSee('198.51.100.7')
            ->assertSee('Huellitas Perdidas');

        $week = $this->actingAs($this->admin())->get(route('admin.system.api.index', ['ventana' => '7d']))->assertOk();
        $this->assertSame(6, $week->viewData('surfaces')['public_api']['requests']);
    }

    public function test_the_log_filters_and_summarises_one_caller(): void
    {
        $partner = ExchangePartner::factory()->active()->create(['name' => 'Huellitas Perdidas']);
        ApiRequest::factory()->forPartner($partner)->count(2)->create();
        ApiRequest::factory()->forPartner($partner)->status(403)->create();
        ApiRequest::factory()->create(['ip' => '203.0.113.9']);

        $response = $this->actingAs($this->admin())->get(route('admin.system.api.requests', ['socio' => $partner->id]))->assertOk();

        $this->assertSame(3, $response->viewData('requests')->total());
        $this->assertSame(3, $response->viewData('callerSummary')['total']);
        $this->assertSame(['2xx' => 2, '4xx' => 1], $response->viewData('callerSummary')['by_class']->all());

        $failed = $this->actingAs($this->admin())->get(route('admin.system.api.requests', ['socio' => $partner->id, 'clase' => '4xx']))->assertOk();
        $this->assertSame(1, $failed->viewData('requests')->total());

        $byIp = $this->actingAs($this->admin())->get(route('admin.system.api.requests', ['ip' => '203.0.113.9']))->assertOk();
        $this->assertSame(1, $byIp->viewData('requests')->total());

        $all = $this->actingAs($this->admin())->get(route('admin.system.api.requests', ['ip' => 'not-an-ip', 'clase' => 'bogus', 'desde' => 'ayer']))->assertOk();
        $this->assertSame(4, $all->viewData('requests')->total());
        $this->assertNull($all->viewData('callerSummary'));
    }

    public function test_unmatched_paths_can_be_filtered(): void
    {
        ApiRequest::factory()->status(404)->create(['route' => null, 'path' => 'api/.env']);
        ApiRequest::factory()->create();

        $response = $this->actingAs($this->admin())->get(route('admin.system.api.requests', ['ruta' => 'unmatched']))->assertOk();

        $this->assertSame(1, $response->viewData('requests')->total());
        $response->assertSee('/api/.env')->assertSee('sin ruta');
    }

    public function test_one_request_shows_its_headers_query_and_body(): void
    {
        $logged = ApiRequest::factory()->create([
            'method' => 'POST',
            'surface' => ApiSurface::Mcp,
            'route' => null,
            'path' => 'mcp',
            'operation' => 'tools/call:search_pets',
            'query' => ['debug' => '1'],
            'headers' => ['accept' => 'application/json'],
            'body' => ['params' => ['name' => 'search_pets']],
        ]);

        $this->actingAs($this->admin())->get(route('admin.system.api.show', $logged))
            ->assertOk()
            ->assertSee('tools/call:search_pets')
            ->assertSee('application/json')
            ->assertSee('&quot;debug&quot;', false);
    }

    public function test_staff_switch_surfaces_and_retention(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->put(route('admin.system.api.settings'), [
            'enabled' => '1',
            'log_meidam' => '1',
            'log_public_api' => '0',
            'log_mcp' => '1',
            'log_webhooks' => '0',
            'retention_days' => 14,
        ])->assertRedirect(route('admin.system.api.index'));

        $settings = app(ApiMonitorSettings::class)->refresh();
        $this->assertTrue($settings->enabled);
        $this->assertFalse($settings->logPublicApi);
        $this->assertFalse($settings->logWebhooks);
        $this->assertSame(14, $settings->retentionDays);
    }

    public function test_retention_is_capped_because_rows_hold_ips(): void
    {
        $this->actingAs($this->admin())->put(route('admin.system.api.settings'), [
            'enabled' => '1',
            'log_meidam' => '1',
            'log_public_api' => '1',
            'log_mcp' => '1',
            'log_webhooks' => '1',
            'retention_days' => 365,
        ])->assertSessionHasErrors('retention_days');
    }
}
