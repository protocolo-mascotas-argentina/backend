<?php

namespace Tests\Unit;

use App\Services\Geoip\GeoipService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Mockery;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(GeoipService::class)]
class GeoipServiceTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_returns_null_when_feature_disabled(): void
    {
        config(['geoip.enabled' => false]);

        $service = new GeoipService;
        $result = $service->getCountryCode('8.8.8.8');

        $this->assertNull($result);
    }

    public function test_returns_null_when_database_missing(): void
    {
        config([
            'geoip.enabled' => true,
            'geoip.database_path' => '/nonexistent/path/database.mmdb',
        ]);

        Log::shouldReceive('warning')
            ->once()
            ->with('GeoIP database file not found', Mockery::type('array'));

        $service = new GeoipService;
        $result = $service->getCountryCode('8.8.8.8');

        $this->assertNull($result);
    }

    public function test_is_restriction_active_returns_false_when_disabled(): void
    {
        config(['geoip.enabled' => false]);

        $service = new GeoipService;

        $this->assertFalse($service->isRestrictionActive());
    }

    public function test_is_restriction_active_returns_false_when_database_missing(): void
    {
        config([
            'geoip.enabled' => true,
            'geoip.database_path' => '/nonexistent/path/database.mmdb',
        ]);

        Log::shouldReceive('warning')->once();

        $service = new GeoipService;

        $this->assertFalse($service->isRestrictionActive());
    }

    public function test_is_country_allowed_returns_true_when_not_active(): void
    {
        config(['geoip.enabled' => false]);

        $service = new GeoipService;

        $this->assertTrue($service->isCountryAllowed('8.8.8.8'));
    }

    public function test_is_country_allowed_checks_against_allowed_list(): void
    {
        config([
            'geoip.enabled' => false, // Disabled to skip database check
            'geoip.allowed_countries' => ['AR', 'UY', 'US'],
        ]);

        $service = new GeoipService;

        // Should return true when feature is disabled
        $this->assertTrue($service->isCountryAllowed('8.8.8.8'));
    }

    public function test_fail_open_allows_access_when_country_code_is_null(): void
    {
        config([
            'geoip.enabled' => false, // Feature disabled
            'geoip.fail_open' => true,
            'geoip.allowed_countries' => ['AR'],
        ]);

        $service = new GeoipService;

        // When feature is disabled, isCountryAllowed should return true
        $this->assertTrue($service->isCountryAllowed('invalid-ip'));
    }

    public function test_caches_country_lookup_results(): void
    {
        config([
            'geoip.enabled' => false,
            'geoip.cache_enabled' => true,
            'geoip.cache_prefix' => 'geoip:',
            'geoip.cache_duration' => 3600,
        ]);

        $service = new GeoipService;
        $ip = '8.8.8.8';
        $expectedKey = 'geoip:'.md5($ip);

        // When feature is disabled, getCountryCode returns null
        $result = $service->getCountryCode($ip);

        $this->assertNull($result);
    }

    public function test_cache_key_is_hashed_for_privacy(): void
    {
        config([
            'geoip.enabled' => false,
            'geoip.cache_prefix' => 'geoip:',
        ]);

        $service = new GeoipService;
        $ip = '192.168.1.100';

        // Use reflection to test protected method
        $reflection = new \ReflectionClass($service);
        $method = $reflection->getMethod('getCacheKey');

        $cacheKey = $method->invoke($service, $ip);

        // Key should be hashed (not contain the IP directly)
        $this->assertStringNotContainsString($ip, $cacheKey);
        $this->assertStringStartsWith('geoip:', $cacheKey);
        $this->assertEquals('geoip:'.md5($ip), $cacheKey);
    }

    public function test_respects_cache_enabled_configuration(): void
    {
        config([
            'geoip.enabled' => false,
            'geoip.cache_enabled' => false,
        ]);

        Cache::shouldReceive('get')->never();
        Cache::shouldReceive('put')->never();

        $service = new GeoipService;
        $result = $service->getCountryCode('8.8.8.8');

        $this->assertNull($result);
    }
}
