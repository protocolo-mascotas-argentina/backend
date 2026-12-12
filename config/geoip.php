<?php

return [
    /*
    |--------------------------------------------------------------------------
    | GeoIP Feature Toggle
    |--------------------------------------------------------------------------
    |
    | Enable or disable the GeoIP country restriction feature globally.
    | When disabled, all visitors will be allowed regardless of location.
    |
    */
    'enabled' => env('GEOIP_ENABLED', false),

    /*
    |--------------------------------------------------------------------------
    | Allowed Countries
    |--------------------------------------------------------------------------
    |
    | List of ISO 3166-1 alpha-2 country codes that are allowed to access
    | the application. Visitors from other countries will see a blocked page.
    |
    | Examples: AR (Argentina), UY (Uruguay), US (United States)
    |
    */
    'allowed_countries' => array_filter(
        array_map('trim', explode(',', env('GEOIP_ALLOWED_COUNTRIES', 'AR,UY,US')))
    ),

    /*
    |--------------------------------------------------------------------------
    | MaxMind Database Path
    |--------------------------------------------------------------------------
    |
    | Path to the MaxMind GeoLite2-Country.mmdb database file.
    | Download from: https://www.maxmind.com/en/geolite2/signup
    |
    */
    'database_path' => env('GEOIP_DATABASE_PATH') ?: storage_path('app/geoip/GeoLite2-Country.mmdb'),

    /*
    |--------------------------------------------------------------------------
    | Cache Configuration
    |--------------------------------------------------------------------------
    |
    | GeoIP lookups can be cached to improve performance and reduce database
    | reads. The cache duration is specified in seconds.
    |
    */
    'cache_enabled' => env('GEOIP_CACHE_ENABLED', true),
    'cache_duration' => env('GEOIP_CACHE_DURATION', 86400), // 24 hours
    'cache_prefix' => 'geoip:',

    /*
    |--------------------------------------------------------------------------
    | Fail-Open Strategy
    |--------------------------------------------------------------------------
    |
    | When true, allows access if the GeoIP database is missing or encounters
    | an error. This prevents blocking legitimate users due to technical issues.
    |
    */
    'fail_open' => env('GEOIP_FAIL_OPEN', true),

    /*
    |--------------------------------------------------------------------------
    | Bypass IPs
    |--------------------------------------------------------------------------
    |
    | IP addresses that should bypass the country restriction check.
    | Useful for development, testing, and whitelisting specific IPs.
    |
    */
    'bypass_ips' => array_filter(
        array_map('trim', explode(',', env('GEOIP_BYPASS_IPS', '127.0.0.1,::1')))
    ),

    /*
    |--------------------------------------------------------------------------
    | Testing Mode
    |--------------------------------------------------------------------------
    |
    | When enabled, the country restriction is bypassed for all visitors.
    | Use this for testing the feature without blocking real traffic.
    |
    */
    'testing_mode' => env('GEOIP_TESTING_MODE', false),

    /*
    |--------------------------------------------------------------------------
    | MaxMind Account Configuration
    |--------------------------------------------------------------------------
    |
    | Account ID and License Key for downloading database updates.
    | Get these from: https://www.maxmind.com/en/account/login
    |
    */
    'maxmind_account_id' => env('MAXMIND_ACCOUNT_ID'),
    'maxmind_license_key' => env('MAXMIND_LICENSE_KEY'),

    /*
    |--------------------------------------------------------------------------
    | Database Update Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for automatic database updates.
    |
    */
    'update' => [
        'enabled' => env('GEOIP_UPDATE_ENABLED', true),
        'edition_id' => 'GeoLite2-Country',
        'download_url' => 'https://download.maxmind.com/app/geoip_download',
        'backup_enabled' => true,
        'max_backups' => 3,
    ],
];
