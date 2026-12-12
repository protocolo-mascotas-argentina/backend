<?php

/**
 * Configuration for anhskohbo/no-captcha. Keys are mapped to the pre-existing
 * RECAPTCHA_* environment variables so no new env configuration is required.
 */
return [
    'secret' => env('RECAPTCHA_SECRET_KEY'),
    'sitekey' => env('RECAPTCHA_SITE_KEY'),
    'options' => [
        'timeout' => 10,
    ],
    'attributes' => [
        'theme' => 'light',
    ],
];
