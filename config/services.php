<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'mobile_app' => [
        'url' => env('MOBILE_APP_URL', 'https://app.misionmascota.org'),
        // Public source of the app (AGPL-3.0), linked from the landing. Empty hides the link.
        'source_url' => env('MOBILE_APP_SOURCE_URL', 'https://github.com/protocolo-mascotas-argentina/app'),
        // Moderation (tombstones phones obey): the operational Ed25519 seed (base64url, 32 bytes) and its
        // certificate "from.until.signature", signed offline by the root key compiled into the app.
        // Make both with `php artisan app:mobile-moderation-key`. Empty: reports still arrive, nothing can be removed.
        'moderation_key' => env('MOBILE_APP_MODERATION_KEY'),
        'moderation_cert' => env('MOBILE_APP_MODERATION_CERT'),
    ],

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'scheme' => 'https',
        'webhook_signing_key' => env('MAILGUN_WEBHOOK_SIGNING_KEY'),
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'typeform' => [
        'secret' => env('TYPEFORM_SECRET'),
    ],

    'google' => [
        'apikey' => env('GOOGLE_MAPS_GEOCODING_API_KEY'),
        'apikey-js' => env('GOOGLE_MAPS_GEOCODING_JS_API_KEY'),
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI', '/auth/google/callback'),
        'analytics_id' => env('GOOGLE_ANALYTICS_ID'),
    ],

    'instagram_publishing' => [
        'account_id' => env('INSTAGRAM_PUBLISHING_ACCOUNT_ID'),
        'access_token' => env('INSTAGRAM_PUBLISHING_ACCESS_TOKEN'),
        'graph_url' => env('INSTAGRAM_PUBLISHING_GRAPH_URL', 'https://graph.facebook.com'),
        'graph_version' => env('INSTAGRAM_PUBLISHING_GRAPH_VERSION', 'v24.0'),
        'dry_run' => (bool) env('INSTAGRAM_PUBLISHING_DRY_RUN', false),
        'username' => env('INSTAGRAM_PUBLISHING_USERNAME'),
    ],

    'apify' => [
        'token' => env('APIFY_TOKEN'),
        'webhook_secret' => env('APIFY_WEBHOOK_SECRET'),
        'base_url' => env('APIFY_BASE_URL', 'https://api.apify.com/v2'),
    ],

    'tavily' => [
        'url' => env('TAVILY_API_URL', 'https://api.tavily.com/search'),
        'key' => env('TAVILY_API_KEY'),
    ],

    'mailerlite' => [
        'token' => env('MAILERLITE_API_TOKEN'),
        'base_url' => env('MAILERLITE_BASE_URL', 'https://connect.mailerlite.com/api'),
        'webhook_secret' => env('MAILERLITE_WEBHOOK_SECRET'),
        'timeout' => (int) env('MAILERLITE_TIMEOUT', 15),
        'consent_version' => env('MAILERLITE_CONSENT_VERSION', '2026-08-17'),

        /*
         * Rendered verbatim next to the opt-in checkboxes and stored with every
         * consent record, so what the person agreed to is always reproducible.
         * Bump 'consent_version' whenever this wording changes.
         */
        'consent_text' => 'Acepto recibir por correo electrónico los boletines de Misión Mascota que elija a continuación. '
            .'Entiendo que mis datos se procesan para el envío de estos boletines, que puedo darme de baja en cualquier '
            .'momento desde mi perfil o desde el enlace al pie de cada envío, y que el envío se realiza a través de MailerLite.',
    ],

    'telegram-bot-api' => [
        'token' => env('TELEGRAM_BOT_TOKEN'),
        'chat_id' => env('TELEGRAM_CHAT_ID'),
        'business_chat_id' => env('TELEGRAM_BUSINESS_CHAT_ID'),
        'community_group_url' => env('TELEGRAM_COMMUNITY_GROUP_URL'),
        'channel_chat_id' => env('TELEGRAM_CHANNEL_CHAT_ID'),
        'channel_topic_id' => env('TELEGRAM_CHANNEL_TOPIC_ID'),
    ],

];
