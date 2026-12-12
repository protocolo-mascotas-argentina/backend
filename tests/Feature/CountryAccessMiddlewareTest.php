<?php

namespace Tests\Feature;

use App\Http\Middleware\CheckCountryAccess;
use App\Models\User;
use App\Services\Geoip\GeoipService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Mockery;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(CheckCountryAccess::class)]
class CountryAccessMiddlewareTest extends TestCase
{
    use DatabaseTransactions;

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_feature_disabled_allows_all_requests(): void
    {
        config(['geoip.enabled' => false]);

        $response = $this->get('/');

        $response->assertStatus(200);
    }

    public function test_authenticated_users_bypass_restriction(): void
    {
        config(['geoip.enabled' => true]);

        $user = User::factory()->create();

        // Mock GeoIP service to return blocked country
        $this->mock(GeoipService::class, function ($mock) {
            $mock->shouldReceive('isCountryAllowed')
                ->never(); // Should not be called for authenticated users
        });

        $response = $this->actingAs($user)->get('/');

        $response->assertStatus(200);
    }

    public function test_allowed_country_passes_through(): void
    {
        config([
            'geoip.enabled' => true,
            'geoip.allowed_countries' => ['AR', 'UY', 'US'],
        ]);

        // Mock GeoIP service to return allowed country
        $this->mock(GeoipService::class, function ($mock) {
            $mock->shouldReceive('isCountryAllowed')
                ->with('201.250.0.1')
                ->andReturn(true);
        });

        $response = $this->get('/', ['REMOTE_ADDR' => '201.250.0.1']);

        $response->assertStatus(200);
    }

    public function test_blocked_country_receives_451(): void
    {
        config([
            'geoip.enabled' => true,
            'geoip.allowed_countries' => ['AR', 'UY', 'US'],
        ]);

        // Mock GeoIP service to return blocked country
        $this->mock(GeoipService::class, function ($mock) {
            $mock->shouldReceive('isCountryAllowed')
                ->with('8.8.8.8')
                ->andReturn(false);

            $mock->shouldReceive('getCountryCode')
                ->with('8.8.8.8')
                ->andReturn('FR');
        });

        $response = $this->get('/', ['REMOTE_ADDR' => '8.8.8.8']);

        $response->assertStatus(451);
        $response->assertViewIs('errors.451');
    }

    public function test_bypass_ips_are_allowed(): void
    {
        config([
            'geoip.enabled' => true,
            'geoip.bypass_ips' => ['127.0.0.1', '192.168.1.100'],
        ]);

        // Mock should not be called for bypass IPs
        $this->mock(GeoipService::class, function ($mock) {
            $mock->shouldReceive('isCountryAllowed')
                ->never();
        });

        $response = $this->get('/', ['REMOTE_ADDR' => '192.168.1.100']);

        $response->assertStatus(200);
    }

    public function test_testing_mode_bypasses_restriction(): void
    {
        config([
            'geoip.enabled' => true,
            'geoip.testing_mode' => true,
        ]);

        // Mock should not be called in testing mode
        $this->mock(GeoipService::class, function ($mock) {
            $mock->shouldReceive('isCountryAllowed')
                ->never();
        });

        $response = $this->get('/', ['REMOTE_ADDR' => '8.8.8.8']);

        $response->assertStatus(200);
    }

    public function test_localhost_is_always_allowed(): void
    {
        config([
            'geoip.enabled' => true,
            'geoip.bypass_ips' => ['127.0.0.1', '::1'],
        ]);

        // Mock should not be called for localhost
        $this->mock(GeoipService::class, function ($mock) {
            $mock->shouldReceive('isCountryAllowed')
                ->never();
        });

        $response = $this->get('/', ['REMOTE_ADDR' => '127.0.0.1']);

        $response->assertStatus(200);
    }

    public function test_blocked_access_includes_country_code_in_view(): void
    {
        config([
            'geoip.enabled' => true,
            'geoip.allowed_countries' => ['AR'],
        ]);

        // Mock GeoIP service
        $this->mock(GeoipService::class, function ($mock) {
            $mock->shouldReceive('isCountryAllowed')
                ->with('1.2.3.4')
                ->andReturn(false);

            $mock->shouldReceive('getCountryCode')
                ->with('1.2.3.4')
                ->andReturn('BR');
        });

        $response = $this->get('/', ['REMOTE_ADDR' => '1.2.3.4']);

        $response->assertStatus(451);
        $response->assertSee('Acceso no disponible en tu región');
    }

    public function test_public_api_surface_bypasses_geoip_from_blocked_country(): void
    {
        config([
            'geoip.enabled' => true,
            'geoip.allowed_countries' => ['AR'],
        ]);

        // Country check must never run for the public AI/agent API surface
        $this->mock(GeoipService::class, function ($mock) {
            $mock->shouldReceive('isCountryAllowed')->never();
        });

        $response = $this->get('/api/v1/meta', ['REMOTE_ADDR' => '8.8.8.8']);

        $response->assertStatus(200);
    }

    public function test_robots_and_llms_files_bypass_geoip_from_blocked_country(): void
    {
        config([
            'geoip.enabled' => true,
            'geoip.allowed_countries' => ['AR'],
        ]);

        $this->mock(GeoipService::class, function ($mock) {
            $mock->shouldReceive('isCountryAllowed')->never();
        });

        foreach (['/robots.txt', '/llms.txt', '/.well-known/llms.txt'] as $path) {
            $this->get($path, ['REMOTE_ADDR' => '8.8.8.8'])->assertOk();
        }
    }

    public function test_mcp_surface_bypasses_geoip_from_blocked_country(): void
    {
        config([
            'geoip.enabled' => true,
            'geoip.allowed_countries' => ['AR'],
        ]);

        $this->mock(GeoipService::class, function ($mock) {
            $mock->shouldReceive('isCountryAllowed')->never();
        });

        // Any hit on the MCP path must skip the country check; the never() mock
        // above is the real assertion. Whatever the MCP handler returns, it is
        // never the geo-block 451.
        $response = $this->get('/mcp', ['REMOTE_ADDR' => '8.8.8.8']);

        $this->assertNotSame(451, $response->getStatusCode());
    }

    public function test_live_retrieval_ai_agent_bypasses_geoip_on_html_pages(): void
    {
        config([
            'geoip.enabled' => true,
            'geoip.allowed_countries' => ['AR'],
        ]);

        $this->mock(GeoipService::class, function ($mock) {
            $mock->shouldReceive('isCountryAllowed')->never();
        });

        $response = $this->withHeaders([
            'User-Agent' => 'Mozilla/5.0 (compatible; ClaudeBot/1.0; +claudebot@anthropic.com)',
        ])->get('/', ['REMOTE_ADDR' => '8.8.8.8']);

        $response->assertStatus(200);
    }

    public function test_training_crawler_is_still_geo_blocked_on_html_pages(): void
    {
        config([
            'geoip.enabled' => true,
            'geoip.allowed_countries' => ['AR'],
        ]);

        $this->mock(GeoipService::class, function ($mock) {
            $mock->shouldReceive('isCountryAllowed')
                ->with('8.8.8.8')
                ->andReturn(false);

            $mock->shouldReceive('getCountryCode')
                ->with('8.8.8.8')
                ->andReturn('US');
        });

        $response = $this->withHeaders([
            'User-Agent' => 'Mozilla/5.0 (compatible; GPTBot/1.1; +https://openai.com/gptbot)',
        ])->get('/', ['REMOTE_ADDR' => '8.8.8.8']);

        $response->assertStatus(451);
    }
}
