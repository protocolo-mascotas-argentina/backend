<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Placement catalog
    |--------------------------------------------------------------------------
    |
    | The surfaces a sponsorship contract can be sold against. Codes are stored
    | in `sponsor_contract_placements`, so removing one here stops serving it
    | without touching historical metrics.
    |
    */
    'placements' => [
        'zone_page_inline' => [
            'label' => 'Página de zona',
            'description' => 'Una tarjeta después del primer grupo de publicaciones de la zona.',
        ],
        'report_detail_footer' => [
            'label' => 'Pie de ficha',
            'description' => 'Una tarjeta compacta al final de la ficha de una publicación.',
        ],
        'alert_digest_footer' => [
            'label' => 'Pie de resumen de alertas',
            'description' => 'Un bloque al final del resumen por email o web.',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Commercial packages
    |--------------------------------------------------------------------------
    |
    | Purely commercial classification. A package never affects rotation or
    | eligibility: it only documents what was sold.
    |
    */
    'packages' => [
        'zone_supporter' => [
            'label' => 'Apoyo de zona',
            'description' => 'Una zona, ubicaciones de zona y ficha.',
        ],
        'community_partner' => [
            'label' => 'Socio comunitario',
            'description' => 'Varias zonas explícitas y todas las ubicaciones del MVP.',
        ],
        'campaign_partner' => [
            'label' => 'Campaña',
            'description' => 'Zonas y ubicaciones seleccionadas, pieza específica de campaña.',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Selection cache
    |--------------------------------------------------------------------------
    */
    'cache' => [
        'ttl' => (int) env('SPONSORS_CACHE_TTL', 600),
        'prefix' => 'sponsors',
    ],

    /*
    |--------------------------------------------------------------------------
    | Creative constraints
    |--------------------------------------------------------------------------
    */
    'creative' => [
        'logo_disk' => env('SPONSORS_LOGO_DISK', 'public'),
        'logo_directory' => 'sponsors/logos',
        'logo_max_kilobytes' => 1024,
        'logo_mimes' => ['png', 'webp', 'jpg', 'jpeg'],
        'message_min' => 10,
        'message_max' => 140,
    ],

    /*
    |--------------------------------------------------------------------------
    | Outbound destinations
    |--------------------------------------------------------------------------
    |
    | Public sponsor links must be https. Local development can opt into http
    | so a sponsor can be previewed against a local site.
    |
    */
    'allow_insecure_destinations' => (bool) env('SPONSORS_ALLOW_INSECURE_DESTINATIONS', false),
    'redirect_rate_limit' => env('SPONSORS_REDIRECT_RATE_LIMIT', '60,1'),

    /*
    |--------------------------------------------------------------------------
    | Contract ending alerts
    |--------------------------------------------------------------------------
    */
    'ending_alert_days' => [30, 7],
];
