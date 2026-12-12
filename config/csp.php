<?php

use App\Utils\Csp\MisionMascotaPreset;
use App\Utils\Csp\ViteNonceGenerator;
use Spatie\Csp\Presets\Basic;
use Spatie\Csp\Presets\BunnyFonts;
use Spatie\Csp\Presets\CloudflareCdn;
use Spatie\Csp\Presets\GoogleAnalytics;
use Spatie\Csp\Presets\GoogleFonts;
use Spatie\Csp\Presets\GoogleMaps;
use Spatie\Csp\Presets\GoogleRecaptcha;
use Spatie\Csp\Presets\GoogleTagManager;
use Spatie\Csp\Presets\JsDelivr;
use Spatie\Csp\Presets\Rollbar;

return [

    /*
     * Presets will determine which CSP headers will be set. A valid CSP preset is
     * any class that implements `Spatie\Csp\Preset`
     */
    'presets' => [
        //
    ],

    /*
     * Register additional global CSP directives here.
     */
    'directives' => [
        //
    ],

    /*
     * These presets which will be put in a report-only policy. This is great for testing out
     * a new policy or changes to existing CSP policy without breaking anything.
     */
    'report_only_presets' => [
        Basic::class,
        GoogleAnalytics::class,
        GoogleTagManager::class,
        GoogleMaps::class,
        GoogleRecaptcha::class,
        GoogleFonts::class,
        BunnyFonts::class,
        JsDelivr::class,
        CloudflareCdn::class,
        Rollbar::class,
        MisionMascotaPreset::class,
    ],

    /*
     * Register additional global report-only CSP directives here.
     */
    'report_only_directives' => [
        //
    ],

    /*
     * All violations against a policy will be reported to this url.
     * A great service you could use for this is https://report-uri.com/
     */
    'report_uri' => env('CSP_REPORT_URI', ''),

    /*
     * Optional separate report url for the report-only policy. When empty,
     * the report-only policy falls back to `report_uri` above.
     */
    'report_only_uri' => env('CSP_REPORT_ONLY_URI', '/api/csp-report'),

    /*
     * The name of the reporting endpoint that violations should be sent to.
     * The endpoint itself must be defined in `reporting_endpoints` below.
     */
    'report_to' => env('CSP_REPORT_TO', ''),

    /*
     * Optional separate reporting endpoint name for the report-only policy.
     * When empty, the report-only policy falls back to `report_to` above.
     */
    'report_only_to' => env('CSP_REPORT_ONLY_TO', 'csp'),

    /*
     * Reporting endpoints that will be sent in the `Reporting-Endpoints` HTTP
     * header. The keys are the endpoint names that can be referenced from
     * `report_to` above.
     */
    'reporting_endpoints' => [
        'csp' => rtrim((string) env('APP_URL'), '/').'/api/csp-report',
    ],

    /*
     * Headers will only be added if this setting is set to true.
     */
    'enabled' => env('CSP_ENABLED', true),

    /*
     * Headers will be added when Vite is hot reloading.
     */
    'enabled_while_hot_reloading' => env('CSP_ENABLED_WHILE_HOT_RELOADING', false),

    /*
     * The class responsible for generating the nonces used in inline tags and headers.
     */
    'nonce_generator' => ViteNonceGenerator::class,

    /*
     * Set false to disable automatic nonce generation and handling.
     * This is useful when you want to use 'unsafe-inline' for scripts/styles
     * and cannot add inline nonces.
     * Note that this will make your CSP policy less secure.
     */
    'nonce_enabled' => env('CSP_NONCE_ENABLED', true),
];
