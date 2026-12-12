<?php

namespace Tests\Feature;

use App\Console\Commands\RollupApiRequests;
use App\Enums\ApiSurface;
use App\Http\Middleware\RecordApiRequest;
use App\Models\ApiRequest;
use App\Models\ApiRequestDaily;
use App\Models\ExchangePartner;
use App\Services\ApiMonitor\ApiRequestRecorder;
use App\Services\ApiMonitor\ApiRequestRollup;
use App\Services\ApiMonitor\PayloadRedactor;
use App\Settings\ApiMonitorSettings;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\CoversClass;
use RuntimeException;
use Tests\TestCase;

#[CoversClass(RecordApiRequest::class)]
#[CoversClass(ApiRequestRecorder::class)]
#[CoversClass(PayloadRedactor::class)]
#[CoversClass(ApiSurface::class)]
#[CoversClass(ApiRequestRollup::class)]
#[CoversClass(RollupApiRequests::class)]
class RecordApiRequestTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['biz.exchange.enabled' => true, 'biz.exchange.publisher' => 'misionmascota.org']);
    }

    public function test_a_public_api_call_is_logged_with_its_metadata_and_no_body(): void
    {
        $this->getJson('/api/v1/meta?species=dog', ['User-Agent' => 'agent/1.0'])->assertOk();

        $logged = ApiRequest::query()->sole();
        $this->assertSame(ApiSurface::PublicApi, $logged->surface);
        $this->assertSame('GET', $logged->method);
        $this->assertSame('api.v1.meta', $logged->route);
        $this->assertSame('api/v1/meta', $logged->path);
        $this->assertSame(200, $logged->status);
        $this->assertSame(['species' => 'dog'], $logged->query);
        $this->assertSame('agent/1.0', $logged->user_agent);
        $this->assertSame('127.0.0.1', $logged->ip);
        $this->assertNull($logged->body);
        $this->assertNull($logged->exchange_partner_id);
    }

    public function test_paths_under_api_that_match_no_route_are_logged_as_probing(): void
    {
        $this->getJson('/api/wp-admin/setup.php')->assertNotFound();

        $logged = ApiRequest::query()->sole();
        $this->assertSame(ApiSurface::PublicApi, $logged->surface);
        $this->assertNull($logged->route);
        $this->assertSame(404, $logged->status);
    }

    public function test_our_own_frontend_endpoints_and_web_pages_are_not_logged(): void
    {
        $this->getJson('/api/pets');
        $this->postJson('/api/csp-report', []);
        $this->get('/');

        $this->assertSame(0, ApiRequest::query()->count());
    }

    public function test_every_api_route_outside_v1_is_internal_or_a_webhook(): void
    {
        $unlisted = collect(app('router')->getRoutes()->getRoutes())
            ->filter(fn (RoutingRoute $route): bool => str_starts_with($route->uri(), 'api/') && ! str_starts_with($route->uri(), 'api/v1/'))
            ->reject(function (RoutingRoute $route): bool {
                $request = Request::create('/'.preg_replace('/\{[^}]+\}/', '1', $route->uri()));
                $request->setRouteResolver(fn (): RoutingRoute => $route);

                return in_array(ApiSurface::fromRequest($request), [null, ApiSurface::Webhook], true);
            })
            ->map(fn (RoutingRoute $route): string => $route->uri())
            ->values()
            ->all();

        $this->assertSame([], $unlisted, 'Add these routes used by our own pages to ApiSurface::INTERNAL_PREFIXES.');
    }

    public function test_refused_partner_calls_are_logged_with_the_partner_when_the_key_is_known(): void
    {
        $this->getJson('/meidam/v1/cases')->assertUnauthorized();

        $paused = ExchangePartner::factory()->active()->create();
        $key = $paused->issueKey();
        $paused->update(['status' => 'paused']);
        $this->withToken($key)->getJson('/meidam/v1/cases')->assertForbidden();

        [$anonymous, $refused] = ApiRequest::query()->orderBy('id')->get()->all();

        $this->assertSame(ApiSurface::Meidam, $anonymous->surface);
        $this->assertSame(401, $anonymous->status);
        $this->assertNull($anonymous->exchange_partner_id);

        $this->assertSame(403, $refused->status);
        $this->assertSame($paused->id, $refused->exchange_partner_id);
        $this->assertArrayNotHasKey('authorization', $refused->headers);
    }

    public function test_an_accepted_partner_call_and_the_discovery_file_are_logged(): void
    {
        $partner = ExchangePartner::factory()->active()->create();

        $this->withToken($partner->issueKey())->getJson('/meidam/v1/cases')->assertOk();
        $this->get('/.well-known/meidam.json')->assertOk();

        $this->assertSame(['meidam.cases.index', 'meidam.discovery'], ApiRequest::query()->orderBy('id')->pluck('route')->all());
        $this->assertSame($partner->id, ApiRequest::query()->where('route', 'meidam.cases.index')->value('exchange_partner_id'));
    }

    public function test_mcp_calls_keep_the_operation_and_the_arguments(): void
    {
        $this->postJson('/mcp', [
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'tools/call',
            'params' => ['name' => 'search_pets', 'arguments' => ['province' => 'Buenos Aires', 'contact_email' => 'x@y.com']],
        ]);

        $logged = ApiRequest::query()->sole();
        $this->assertSame(ApiSurface::Mcp, $logged->surface);
        $this->assertSame('tools/call:search_pets', $logged->operation);
        $this->assertSame('Buenos Aires', $logged->body['params']['arguments']['province']);
        $this->assertSame(PayloadRedactor::HIDDEN, $logged->body['params']['arguments']['contact_email']);
    }

    public function test_webhook_bodies_are_kept_without_contact_details_or_secrets(): void
    {
        $this->post('/api/mail/permanent-failure', [
            'signature' => ['token' => 'abc', 'signature' => 'deadbeef'],
            'event-data' => ['recipient' => 'persona@example.com', 'reason' => 'llamar al 11 4444 5555'],
        ]);

        $logged = ApiRequest::query()->sole();
        $this->assertSame(ApiSurface::Webhook, $logged->surface);
        $this->assertSame(PayloadRedactor::HIDDEN, $logged->body['signature']);
        $this->assertSame(PayloadRedactor::HIDDEN, $logged->body['event-data']['recipient']);
        $this->assertSame('llamar al '.PayloadRedactor::HIDDEN, $logged->body['event-data']['reason']);
    }

    public function test_oversized_bodies_are_truncated(): void
    {
        $this->postJson('/api/extraviados', ['notes' => str_repeat('a', ApiRequestRecorder::BODY_LIMIT + 100)]);

        $body = ApiRequest::query()->sole()->body;
        $this->assertTrue($body['_truncated']);
        $this->assertSame(ApiRequestRecorder::BODY_LIMIT, strlen($body['_preview']));
    }

    public function test_crashes_are_logged_with_their_status(): void
    {
        Route::get('/api/v1/boom', fn () => throw new RuntimeException('boom'))->name('api.v1.boom');

        $this->getJson('/api/v1/boom')->assertServerError();

        $this->assertSame(500, ApiRequest::query()->sole()->status);
    }

    public function test_switching_off_the_log_or_one_surface_stops_recording(): void
    {
        $settings = app(ApiMonitorSettings::class);
        $settings->logPublicApi = false;
        $settings->save();

        $this->getJson('/api/v1/meta');
        $this->get('/.well-known/meidam.json');
        $this->assertSame(['meidam.discovery'], ApiRequest::query()->pluck('route')->all());

        $settings->enabled = false;
        $settings->save();

        $this->get('/.well-known/meidam.json');
        $this->assertSame(1, ApiRequest::query()->count());
    }

    public function test_a_logging_failure_never_reaches_the_caller(): void
    {
        $this->mock(ApiRequestRecorder::class)->shouldReceive('record')->andThrow(new RuntimeException('db down'));

        $this->getJson('/api/v1/meta')->assertOk();
    }

    public function test_the_rollup_folds_a_day_with_percentiles_and_distinct_callers(): void
    {
        $day = CarbonImmutable::yesterday();
        $partner = ExchangePartner::factory()->active()->create();

        foreach ([10, 20, 30, 40, 100] as $ms) {
            ApiRequest::factory()->create(['duration_ms' => $ms, 'ip' => '10.0.0.1', 'created_at' => $day->setTime(12, 0)]);
        }
        ApiRequest::factory()->create(['duration_ms' => 50, 'ip' => '10.0.0.2', 'created_at' => $day->setTime(13, 0)]);
        ApiRequest::factory()->forPartner($partner)->status(403)->create(['duration_ms' => 5, 'created_at' => $day->setTime(14, 0)]);
        ApiRequest::factory()->status(404)->create(['route' => null, 'created_at' => $day->setTime(15, 0)]);
        ApiRequest::factory()->create(['created_at' => now()]);

        $this->artisan('app:rollup-api-requests')->assertSuccessful();
        $this->artisan('app:rollup-api-requests')->expectsOutput('Nada pendiente.')->assertSuccessful();

        $ok = ApiRequestDaily::query()->where('route', 'api.v1.pets.index')->where('status_class', '2xx')->sole();
        $this->assertSame(6, $ok->requests);
        $this->assertSame(30, $ok->p50_ms);
        $this->assertSame(100, $ok->p95_ms);
        $this->assertSame(100, $ok->max_ms);
        $this->assertSame(2, $ok->callers);

        $this->assertSame(1, ApiRequestDaily::query()->where('route', 'meidam.cases.index')->where('status_class', '4xx')->value('requests'));
        $this->assertSame(1, ApiRequestDaily::query()->where('route', ApiRequestDaily::UNMATCHED_ROUTE)->value('requests'));
        $this->assertSame(3, ApiRequestDaily::query()->count());

        $this->artisan('app:rollup-api-requests', ['--day' => $day->toDateString()])->assertSuccessful();
        $this->assertSame(3, ApiRequestDaily::query()->count());
    }

    public function test_a_missed_night_is_rolled_up_on_the_next_run(): void
    {
        ApiRequest::factory()->create(['created_at' => now()->subDays(3)]);
        ApiRequest::factory()->create(['created_at' => now()->subDay()]);

        $this->assertCount(3, app(ApiRequestRollup::class)->pendingDays());

        $this->artisan('app:rollup-api-requests')->assertSuccessful();

        $this->assertSame(2, ApiRequestDaily::query()->count());
        $this->assertSame([], app(ApiRequestRollup::class)->pendingDays());
    }

    public function test_raw_rows_are_pruned_after_the_retention_but_the_rollup_stays(): void
    {
        $settings = app(ApiMonitorSettings::class);
        $settings->retentionDays = 7;
        $settings->save();

        $old = ApiRequest::factory()->create(['created_at' => now()->subDays(8)]);
        $recent = ApiRequest::factory()->create(['created_at' => now()->subDays(6)]);
        $this->artisan('app:rollup-api-requests')->assertSuccessful();

        $this->artisan('model:prune', ['--model' => [ApiRequest::class]])->assertSuccessful();

        $this->assertModelMissing($old);
        $this->assertModelExists($recent);
        $this->assertSame(2, ApiRequestDaily::query()->count());
    }
}
