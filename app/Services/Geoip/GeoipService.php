<?php

namespace App\Services\Geoip;

use GeoIp2\Database\Reader;
use GeoIp2\Exception\AddressNotFoundException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class GeoipService
{
    protected ?Reader $reader = null;

    /**
     * Get the country code for a given IP address.
     *
     * @return string|null ISO 3166-1 alpha-2 country code or null on error
     */
    public function getCountryCode(string $ip): ?string
    {
        if (! $this->isRestrictionActive()) {
            return null;
        }

        // Check cache first
        if (config('geoip.cache_enabled')) {
            $cached = $this->getCachedCountry($ip);
            if ($cached !== null) {
                return $cached;
            }
        }

        // Resolve from database
        $countryCode = $this->resolveCountryFromDatabase($ip);

        // Cache the result
        if ($countryCode !== null && config('geoip.cache_enabled')) {
            $this->cacheCountry($ip, $countryCode);
        }

        return $countryCode;
    }

    /**
     * Check if the given IP is from an allowed country.
     */
    public function isCountryAllowed(string $ip): bool
    {
        if (! $this->isRestrictionActive()) {
            return true;
        }

        $countryCode = $this->getCountryCode($ip);

        // If we couldn't determine the country, fail open
        if ($countryCode === null) {
            if (config('geoip.fail_open')) {
                return true;
            }

            return false;
        }

        $allowedCountries = config('geoip.allowed_countries', []);

        return in_array($countryCode, $allowedCountries, true);
    }

    /**
     * Check if the GeoIP restriction feature is active.
     */
    public function isRestrictionActive(): bool
    {
        if (! config('geoip.enabled')) {
            return false;
        }

        $databasePath = config('geoip.database_path');

        if (! file_exists($databasePath)) {
            Log::warning('GeoIP database file not found', [
                'path' => $databasePath,
            ]);

            return false;
        }

        return true;
    }

    /**
     * Resolve country code from MaxMind database.
     */
    protected function resolveCountryFromDatabase(string $ip): ?string
    {
        try {
            $reader = $this->getReader();
            $record = $reader->country($ip);

            return $record->country->isoCode;
        } catch (AddressNotFoundException $e) {
            Log::info('GeoIP address not found in database', [
                'ip' => $ip,
                'message' => $e->getMessage(),
            ]);

            return null;
        } catch (\Exception $e) {
            Log::error('GeoIP lookup failed', [
                'ip' => $ip,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Get the MaxMind Reader instance (lazy loading).
     */
    protected function getReader(): Reader
    {
        if ($this->reader === null) {
            $databasePath = config('geoip.database_path');
            $this->reader = new Reader($databasePath);
        }

        return $this->reader;
    }

    /**
     * Get cached country code for IP.
     */
    protected function getCachedCountry(string $ip): ?string
    {
        $cacheKey = $this->getCacheKey($ip);

        return Cache::get($cacheKey);
    }

    /**
     * Cache country code for IP.
     */
    protected function cacheCountry(string $ip, string $countryCode): void
    {
        $cacheKey = $this->getCacheKey($ip);
        $duration = config('geoip.cache_duration', 86400);

        Cache::put($cacheKey, $countryCode, $duration);
    }

    /**
     * Generate cache key for IP address (hashed for privacy).
     */
    protected function getCacheKey(string $ip): string
    {
        $prefix = config('geoip.cache_prefix', 'geoip:');
        $hash = md5($ip);

        return $prefix.$hash;
    }
}
