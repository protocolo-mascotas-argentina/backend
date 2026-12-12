<?php

/**
 * Application-level reCAPTCHA behaviour layered on top of anhskohbo/no-captcha
 * (widget/verification config lives in config/captcha.php). `enabled` gates the
 * `captcha` validation rule in form requests and the widget render in Blade;
 * `default_language` sets the widget language passed to NoCaptcha::renderJs().
 */
return [

    /**
     * Whether reCAPTCHA is active.
     * Disabled by default in the local environment so forms can be submitted
     * without solving a challenge. Override per-environment with RECAPTCHA_ENABLED.
     */
    'enabled' => env('RECAPTCHA_ENABLED', env('APP_ENV') !== 'local'),

    /**
     * The reCAPTCHA widget language code.
     *
     * @see https://developers.google.com/recaptcha/docs/language
     */
    'default_language' => 'es',
];
