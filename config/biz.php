<?php

return [
    'comparison-treshold' => env('BIZ_COMPARISON_TRESHOLD', 600),
    'match-treshold' => env('BIZ_COMPARISON_MATCH_TRESHOLD', 80),

    /*
     * Who the instance is: the address people write to and the host printed on
     * posters, stories and captions. Own hosts are the domains whose links count
     * as the site itself (bare domains, no scheme, no `www.`).
     */
    'contact_email' => env('BIZ_CONTACT_EMAIL', env('MAIL_FROM_ADDRESS', 'hello@example.com')),
    'site_host' => env('BIZ_SITE_HOST', parse_url((string) env('APP_URL', 'http://localhost'), PHP_URL_HOST)),
    'own_hosts' => array_values(array_filter(explode(',', (string) env('BIZ_OWN_HOSTS', parse_url((string) env('APP_URL', 'http://localhost'), PHP_URL_HOST))))),

    /*
     * Where the source of the code this instance runs can be downloaded. The
     * AGPL asks a modified instance to offer its own source to its users, so a
     * fork points this at its repository. Empty hides the footer link.
     */
    'source_code_url' => env('BIZ_SOURCE_CODE_URL', 'https://github.com/protocolo-mascotas-argentina/backend'),

    /*
     * The coincidence process: how a match that was flagged as worth checking
     * is walked through by both families.
     */
    'contact_unlock' => [
        // Net votes from outside the pair (both families excluded) a match
        // needs before each side may see the other's contact details. One
        // rung below match_cases.min_votes_balance, which opens a case.
        'min_votes_balance' => (int) env('BIZ_CONTACT_UNLOCK_MIN_VOTES', 1),

        // Distinct posts whose details one account may unlock, so a fake
        // post matching dozens of families cannot harvest their phones.
        'daily_cap' => (int) env('BIZ_CONTACT_UNLOCK_DAILY_CAP', 5),
        'total_cap' => (int) env('BIZ_CONTACT_UNLOCK_TOTAL_CAP', 20),
        'per_post_cap' => (int) env('BIZ_CONTACT_UNLOCK_PER_POST_CAP', 10),
    ],

    'match_cases' => [
        // Net votes (upvotes minus downvotes, ignoring the two families
        // involved) needed to whitelist a comparison without an admin.
        'min_votes_balance' => (int) env('BIZ_MATCH_CASE_MIN_VOTES', 2),

        // Days a case waits for an answer before it expires, and when the
        // single reminder goes out.
        'expiry_days' => (int) env('BIZ_MATCH_CASE_EXPIRY_DAYS', 14),
        'reminder_days' => (int) env('BIZ_MATCH_CASE_REMINDER_DAYS', 5),

        // A case being actively verified only expires after this many idle days.
        'verifying_idle_days' => (int) env('BIZ_MATCH_CASE_IDLE_DAYS', 21),

        // Days a lone confirmation waits before the case is flagged to the team.
        'awaiting_counterpart_days' => (int) env('BIZ_MATCH_CASE_AWAITING_DAYS', 5),

        // Cap of coincidence emails a single post may trigger in one day.
        'daily_email_cap' => (int) env('BIZ_MATCH_CASE_DAILY_EMAIL_CAP', 3),
    ],

    /*
     * Listas de revisión: pairs the team sends to the families involved.
     */
    'review_lists' => [
        // Days a list lives by default, and the most a curator may choose.
        'expiry_days' => (int) env('BIZ_REVIEW_LIST_EXPIRY_DAYS', 14),
        'max_expiry_days' => (int) env('BIZ_REVIEW_LIST_MAX_EXPIRY_DAYS', 30),

        // Days an expired list is kept for auditing before it is purged.
        'purge_after_days' => (int) env('BIZ_REVIEW_LIST_PURGE_AFTER_DAYS', 7),

        // Hours a recipient's personal link opens the contact details.
        'link_hours' => (int) env('BIZ_REVIEW_LIST_LINK_HOURS', 72),

        // Minutes between two "send me a new link" requests of one recipient.
        'link_request_cooldown_minutes' => (int) env('BIZ_REVIEW_LIST_LINK_COOLDOWN', 15),
    ],

    /*
     * Photos staged from the lost/found publishing wizard. The same numbers
     * drive the uploader UI, the staging endpoint and the form requests.
     */
    /*
     * The angles a pet is photographed from. Used by the post-publication
     * uploader on the pet page and by the IDM form, so both ask for the same
     * shots and a photo means the same thing wherever it was taken.
     */
    /**
     * Where media that is not public lives. Kept off the 'public' disk so a
     * restricted image has no guessable URL, only the gated media route.
     */
    'media' => [
        'private_disk' => env('BIZ_MEDIA_PRIVATE_DISK', 'media-private'),
    ],

    'pet_photo_angles' => [
        'frente' => 'Frente',
        'lateral-izquierdo' => 'Lateral izquierdo',
        'lateral-derecho' => 'Lateral derecho',
        'lomo' => 'Lomo',
        'panza' => 'Panza',
        'cola' => 'Cola',
        'patas-delanteras' => 'Patas delanteras',
        'patas-traseras' => 'Patas traseras',
    ],

    'form_photos' => [
        'min' => (int) env('BIZ_FORM_PHOTOS_MIN', 5),
        'max' => (int) env('BIZ_FORM_PHOTOS_MAX', 10),
        'max_size_mb' => (int) env('BIZ_FORM_PHOTOS_MAX_SIZE_MB', 10),

        /*
         * Phone photos arrive at 4-6MB, which crawls over a mobile uplink and
         * gets re-encoded to about 300KB by the server anyway. Anything heavier
         * than this is downscaled in the browser before it leaves the device.
         */
        'optimize_over_mb' => (int) env('BIZ_FORM_PHOTOS_OPTIMIZE_OVER_MB', 2),
    ],

    /*
     * The story of what happened is what search groups actually read, so it is
     * mandatory. The minimum length is what keeps "se perdio" out of it.
     */
    'form_story' => [
        'min' => (int) env('BIZ_FORM_STORY_MIN', 30),
    ],

    /*
     * How long families actually take to fill a form. The clock starts server
     * side when the form page is served and stops when the submission lands.
     * Anything past the cap is a tab left open overnight, not a fill time, so
     * it is dropped instead of dragging the averages up.
     */
    'form_timing' => [
        'max_seconds' => (int) env('BIZ_FORM_TIMING_MAX_SECONDS', 7200),
    ],

    'reunited' => [
        'sources' => [
            'mision_mascota' => '💜 Coincidencia en Misión Mascota',
            'social_media' => '📱 Redes sociales',
            'flyer' => '📍 Cartel o volante',
            'vet_shelter' => '🏥 Veterinaria o refugio',
            'neighbor' => '👥 Un vecino o conocido',
            'chip' => '🔎 Lectura de chip',
            'other' => '✨ Otro medio',
        ],

        /*
         * Reunions wall (/reencuentros). Every insight needs `min_sample`
         * reunions behind it or it stays hidden; timings beyond `max_days`
         * or below zero are treated as bad data and never shown.
         */
        'wall' => [
            'per_page' => 24,
            'min_sample' => 20,
            'max_days' => 730,
            'long_search_days' => 30,
            'stats_ttl' => 3600,
            'reaction_milestones' => [10, 50, 100],
        ],
    ],

    'poster_studio' => [
        'ai_provider' => env('POSTER_AI_PROVIDER', 'openai'),
        'ai_model' => env('POSTER_AI_MODEL', 'gpt-5'),
        'ai_timeout' => (int) env('POSTER_AI_TIMEOUT', 90),
        'description_max_input' => 600,
        'seo_auto' => (bool) env('POSTER_SEO_AUTO', true),

        // AI image (generative) poster: a themed backdrop is generated by an
        // image model, then the real photo and unmodified logo are composited
        // on top so both stay intact.
        // Off by default: the image prompt carried the owner's contact phone to
        // a foreign model provider, and the composited poster path draws it locally.
        'ai_image_enabled' => (bool) env('POSTER_AI_IMAGE_ENABLED', false),
        'ai_image_provider' => env('POSTER_AI_IMAGE_PROVIDER', 'gemini'),
        'ai_image_model' => env('POSTER_AI_IMAGE_MODEL', 'gemini-2.5-flash-image'),
        'ai_image_timeout' => (int) env('POSTER_AI_IMAGE_TIMEOUT', 120),
    ],
    'huellar' => [
        // Photo analysis that fills huellar_details (staff "Consultar Huellar",
        // quick sightings, imported posts). Runs in-process through HuellarAgent.
        'ai_enabled' => (bool) env('HUELLAR_AI_ENABLED', true),
        'ai_provider' => env('HUELLAR_AI_PROVIDER', 'gemini'),
        'ai_model' => env('HUELLAR_AI_MODEL', 'gemini-3.8-flash'),
        'ai_timeout' => (int) env('HUELLAR_AI_TIMEOUT', 300),
        'max_photos' => (int) env('HUELLAR_AI_MAX_PHOTOS', 4),
    ],
    'pet_attributes' => [
        // Fills the physical traits the matching engine needs (porte, largo de
        // pelaje, colores de pelaje) when a post arrives without them.
        'ai_enabled' => (bool) env('PET_ATTRIBUTES_AI_ENABLED', true),
        'ai_auto' => (bool) env('PET_ATTRIBUTES_AI_AUTO', true),
        'ai_provider' => env('PET_ATTRIBUTES_AI_PROVIDER', env('POSTER_AI_PROVIDER', 'openai')),
        'ai_model' => env('PET_ATTRIBUTES_AI_MODEL', env('POSTER_AI_MODEL', 'gpt-5')),
        'ai_timeout' => (int) env('PET_ATTRIBUTES_AI_TIMEOUT', 90),
        'max_photos' => (int) env('PET_ATTRIBUTES_AI_MAX_PHOTOS', 3),

        // 0-10 confidence the agent must report for a field to be written.
        // Below it the field stays null and the pet stays in the human queue.
        'min_confidence' => (int) env('PET_ATTRIBUTES_AI_MIN_CONFIDENCE', 6),

        // Text-only runs (no usable photo) never beat this ceiling, so a weak
        // guess made from the description alone is filtered out.
        'text_only_confidence_cap' => (int) env('PET_ATTRIBUTES_AI_TEXT_ONLY_CAP', 7),
    ],
    'meidam' => [
        // The MEIDAM-AR spec repository, installed by Composer. To work on a draft
        // version point it at a checkout inside the project, so Sail can see it:
        // MEIDAM_PATH=/var/www/html/.meidam-ar
        'path' => env('MEIDAM_PATH', base_path('vendor/protocolo-mascotas-argentina/meidam-ar')),

        // Public spec repository, linked from the developers pages.
        'repository_url' => 'https://github.com/protocolo-mascotas-argentina/MEIDAM-AR',

        // Domain the published schemas, OpenAPI and Markdown are rendered against.
        'canonical_url' => env('MEIDAM_CANONICAL_URL', env('APP_URL', 'http://localhost')),
    ],
    'agent_search' => [
        // Scored search for external AI agents (MCP find_matching_pets and
        // POST /api/v1/pets/match). Off: the tool is not listed and the
        // endpoint answers 404.
        'enabled' => (bool) env('BIZ_AGENT_SEARCH_ENABLED', false),

        // Per IP, across both channels. Chat AIs share outbound IPs, so watch
        // /admin/sistema/uso-ia before tightening.
        'per_minute' => (int) env('BIZ_AGENT_SEARCH_PER_MINUTE', 10),
        'per_day' => (int) env('BIZ_AGENT_SEARCH_PER_DAY', 200),

        // Logged searches are deleted after this many days.
        'log_days' => 90,
    ],
    'exchange' => [
        // MEIDAM-AR Intercambio. Off until a partner signs: every endpoint and
        // the discovery file answer 404, and no change is recorded.
        'enabled' => (bool) env('BIZ_EXCHANGE_ENABLED', false),

        // Our identity in the protocol: the domain serving /.well-known/meidam.json.
        'publisher' => env('BIZ_EXCHANGE_PUBLISHER', parse_url((string) env('APP_URL', 'http://localhost'), PHP_URL_HOST)),

        // Posts updated within this window are shared with partner platforms,
        // closed ones included so copies get closed too.
        'window_days' => (int) env('BIZ_EXCHANGE_WINDOW_DAYS', 180),

        // Per key, announced in the discovery file.
        'limits' => [
            'per_minute' => (int) env('BIZ_EXCHANGE_PER_MINUTE', 60),
            'per_day' => (int) env('BIZ_EXCHANGE_PER_DAY', 10000),
            'searches_per_day' => (int) env('BIZ_EXCHANGE_SEARCHES_PER_DAY', 500),
        ],

        // Found cases partners push to us (cases:write). Switched on at
        // /admin/sistema/intercambio (ExchangeSettings::inboundEnabled).
        'inbound' => [
            // Holder of every partner case; falls back to the Instagram import bot.
            'bot_user_id' => env('BIZ_EXCHANGE_INBOUND_BOT_USER_ID', env('EXTERNAL_IMPORT_BOT_USER_ID')),
            'pushes_per_minute' => (int) env('BIZ_EXCHANGE_PUSHES_PER_MINUTE', 30),
            'pushes_per_day' => (int) env('BIZ_EXCHANGE_PUSHES_PER_DAY', 200),
            'max_photos' => 6,
            'max_age_days' => 60,
            'photo_max_bytes' => 10 * 1024 * 1024,
            // Days a partner case stays up without a fresh push.
            'visible_days' => 60,
            // A post of ours this close in place and time, scoring at least the
            // match threshold, flags the partner case as a possible duplicate.
            'duplicate_radius_km' => 5,
            'duplicate_days' => 10,
        ],
    ],
    'photo_similarity' => [
        // Photo-to-photo comparison by image embeddings. Runs in shadow: it
        // never feeds the matching score, and only spends on posts that got
        // at least `min_supports` apoyos solidarios.
        'enabled' => (bool) env('PHOTO_SIMILARITY_ENABLED', false),
        'queue' => env('PHOTO_SIMILARITY_QUEUE', 'photo-similarity'),
        'min_supports' => (int) env('PHOTO_SIMILARITY_MIN_SUPPORTS', 1),

        'embedding_provider' => env('PHOTO_SIMILARITY_EMBEDDING_PROVIDER', 'gemini'),
        'embedding_model' => env('PHOTO_SIMILARITY_EMBEDDING_MODEL', 'gemini-embedding-2'),
        'embedding_dimensions' => (int) env('PHOTO_SIMILARITY_EMBEDDING_DIMENSIONS', 768),
        'embedding_timeout' => (int) env('PHOTO_SIMILARITY_EMBEDDING_TIMEOUT', 60),

        // Vision call that labels each photo's angle and tells whether the
        // animal is visible at all; photos without a visible pet are not embedded.
        'view_provider' => env('PHOTO_SIMILARITY_VIEW_PROVIDER', 'gemini'),
        'view_model' => env('PHOTO_SIMILARITY_VIEW_MODEL', 'gemini-3.5-flash-lite'),
        'view_timeout' => (int) env('PHOTO_SIMILARITY_VIEW_TIMEOUT', 60),

        // Caps per post so one heavily matched case cannot run up the bill.
        'max_photos_per_pet' => (int) env('PHOTO_SIMILARITY_MAX_PHOTOS_PER_PET', 4),
        'max_pairs_per_post' => (int) env('PHOTO_SIMILARITY_MAX_PAIRS_PER_POST', 30),

        // Admin "búsqueda completa": one post against every embedded photo,
        // ignoring species, gender, zone and dates, to catch matches the
        // engine missed because of bad data. Keeps the best hits per run.
        'full_search_min_score' => (float) env('PHOTO_SIMILARITY_FULL_SEARCH_MIN_SCORE', 0.60),
        'full_search_max_results' => (int) env('PHOTO_SIMILARITY_FULL_SEARCH_MAX_RESULTS', 100),
    ],
    'photo_lookup' => [
        // "Buscar por foto" beta: a user uploads photos and gets back the
        // active posts whose embedded photos look alike. It searches the
        // corpus photo_similarity already built; it never embeds posts itself.
        'monthly_limit' => (int) env('PHOTO_LOOKUP_MONTHLY_LIMIT', 2),
        'max_images' => (int) env('PHOTO_LOOKUP_MAX_IMAGES', 3),
        'max_image_mb' => (int) env('PHOTO_LOOKUP_MAX_IMAGE_MB', 8),

        // Cosine similarity a post photo must reach to be shown, and how many
        // posts are shown at most. Below `few_results` the page tells the user
        // we keep looking and may reach them through their account.
        'min_score' => (float) env('PHOTO_LOOKUP_MIN_SCORE', 0.70),
        'max_results' => (int) env('PHOTO_LOOKUP_MAX_RESULTS', 12),
        'few_results' => (int) env('PHOTO_LOOKUP_FEW_RESULTS', 3),

        // Uploaded photos are kept this long so "Reportá tu caso" can reuse them.
        'retention_days' => (int) env('PHOTO_LOOKUP_RETENTION_DAYS', 30),
    ],
    'social_leads' => [
        // "Vale la pena revisar": social posts a person may attach to cases
        // from the browser extension per calendar day.
        'daily_cap' => (int) env('SOCIAL_LEADS_DAILY_CAP', 20),
    ],
    'extension' => [
        // Searches the browser extension starts (a photo search, or the
        // Buscador half of a post analysis) use these free credits first,
        // one each, per user per calendar day; then the wallet or the site's
        // allowances. See App\Services\Extension\ExtensionAllowance.
        'daily_free_credits' => (int) env('EXTENSION_DAILY_FREE_CREDITS', 6),
    ],
    'quick_search' => [
        // "Búsqueda rápida" beta: a verified user types what happened in their
        // own words and gets back the posts most likely to be their case. The
        // master switch covers both the page and the per-post search index;
        // who sees the page and how results are weighed live in QuickSearchSettings.
        'enabled' => (bool) env('QUICK_SEARCH_ENABLED', false),
        'queue' => env('QUICK_SEARCH_QUEUE', 'default'),

        // Turns the typed text into structured filters. Short timeout: when it
        // runs out the search goes on simplified instead of failing.
        'parser_provider' => env('QUICK_SEARCH_PARSER_PROVIDER', 'gemini'),
        'parser_model' => env('QUICK_SEARCH_PARSER_MODEL', 'gemini-3.5-flash-lite'),
        'parser_timeout' => (int) env('QUICK_SEARCH_PARSER_TIMEOUT', 4),
        'parse_cache_hours' => (int) env('QUICK_SEARCH_PARSE_CACHE_HOURS', 24),

        // Cleans each post's free-text description into a short summary and a
        // list of distinctive marks. Only re-run when the description changes.
        'normalizer_provider' => env('QUICK_SEARCH_NORMALIZER_PROVIDER', 'gemini'),
        'normalizer_model' => env('QUICK_SEARCH_NORMALIZER_MODEL', 'gemini-3.5-flash-lite'),
        'normalizer_timeout' => (int) env('QUICK_SEARCH_NORMALIZER_TIMEOUT', 60),

        // Fresh searches (those that ran the parser) per user per day, and
        // searches with a photo per user per calendar month.
        'daily_limit' => (int) env('QUICK_SEARCH_DAILY_LIMIT', 3),
        'photo_monthly_limit' => (int) env('QUICK_SEARCH_PHOTO_MONTHLY_LIMIT', 10),
        'max_image_mb' => (int) env('QUICK_SEARCH_MAX_IMAGE_MB', 8),

        // Expired posts stay searchable this long after they expired.
        'expired_window_days' => (int) env('QUICK_SEARCH_EXPIRED_WINDOW_DAYS', 90),
        'max_candidates' => (int) env('QUICK_SEARCH_MAX_CANDIDATES', 600),
        'max_results' => (int) env('QUICK_SEARCH_MAX_RESULTS', 24),

        // Cosine ranges mapped onto 0..1. Embedding similarities never use the
        // whole [-1, 1] range, so the floor is what "unrelated" looks like.
        'text_similarity_floor' => (float) env('QUICK_SEARCH_TEXT_FLOOR', 0.35),
        'text_similarity_ceiling' => (float) env('QUICK_SEARCH_TEXT_CEILING', 0.85),
        'photo_similarity_floor' => (float) env('QUICK_SEARCH_PHOTO_FLOOR', 0.50),
        'photo_similarity_ceiling' => (float) env('QUICK_SEARCH_PHOTO_CEILING', 0.90),

        // Search log and uploaded photos are purged after these many days.
        'log_retention_days' => (int) env('QUICK_SEARCH_LOG_RETENTION_DAYS', 90),
        'image_retention_days' => (int) env('QUICK_SEARCH_IMAGE_RETENTION_DAYS', 7),
    ],
    'matching_showcase' => [
        // "Así buscamos" on /como-funciona: a frozen replay of how one real lost
        // case was narrowed down. The universe is every found and seen post
        // published in this window around the loss date.
        'window_days_before' => (int) env('MATCHING_SHOWCASE_WINDOW_DAYS_BEFORE', 7),
        'window_days_after' => (int) env('MATCHING_SHOWCASE_WINDOW_DAYS_AFTER', 45),

        // Same defaults the engine scans with (see ScanPetComparisons).
        'default_radius_km' => (int) env('MATCHING_SHOWCASE_DEFAULT_RADIUS_KM', 60),
        'date_margin_days' => (int) env('MATCHING_SHOWCASE_DATE_MARGIN_DAYS', 0),

        // Photo cosine similarity a candidate must reach to survive, how many
        // look-alikes are shown, and how many are needed to publish at all
        // (0: a case with no look-alike yet shows the search still going).
        'min_photo_score' => (float) env('MATCHING_SHOWCASE_MIN_PHOTO_SCORE', 0.70),
        'max_finalists' => (int) env('MATCHING_SHOWCASE_MAX_FINALISTS', 6),
        'min_finalists' => (int) env('MATCHING_SHOWCASE_MIN_FINALISTS', 0),

        // Spend cap: candidates without photo scores embedded per build.
        'max_photo_pairs' => (int) env('MATCHING_SHOWCASE_MAX_PHOTO_PAIRS', 40),

        // Thumbnails drawn in the cloud; the counters always show real totals.
        'max_tiles' => (int) env('MATCHING_SHOWCASE_MAX_TILES', 150),

        // Positions are snapped to this grid before leaving the server.
        'grid_km' => (float) env('MATCHING_SHOWCASE_GRID_KM', 0.5),
    ],
    'search_report' => [
        // "Estado de tu búsqueda": the owner of a paid lost post replays the
        // showcase of their own case, from a week before the loss up to today.
        // A rebuild may spend on photo scores, so it can be asked for at most
        // once in this many days.
        'cooldown_days' => (int) env('SEARCH_REPORT_COOLDOWN_DAYS', 7),
    ],
    'external_import' => [
        'enabled' => (bool) env('EXTERNAL_IMPORT_ENABLED', true),
        'bot_user_id' => env('EXTERNAL_IMPORT_BOT_USER_ID'),
        'ai_provider' => env('POSTER_AI_PROVIDER', 'openai'),
        'ai_model' => env('POSTER_AI_MODEL', 'gpt-5'),
        'ai_timeout' => (int) env('POSTER_AI_TIMEOUT', 90),
        'max_comments' => (int) env('EXTERNAL_IMPORT_MAX_COMMENTS', 20),
    ],
    'web_search' => [
        'enabled' => (bool) env('WEB_SEARCH_ENABLED', false),
        'ai_provider' => env('WEB_SEARCH_AI_PROVIDER', 'openai'),
        'ai_model' => env('WEB_SEARCH_AI_MODEL', 'gpt-5'),
        'ai_timeout' => (int) env('WEB_SEARCH_AI_TIMEOUT', 120),
        'max_steps' => (int) env('WEB_SEARCH_MAX_STEPS', 6),
        'max_results' => (int) env('WEB_SEARCH_MAX_RESULTS', 6),
        'include_images' => (bool) env('WEB_SEARCH_INCLUDE_IMAGES', true),
        'min_confidence' => (int) env('WEB_SEARCH_MIN_CONFIDENCE', 60),
        'alert_confidence' => (int) env('WEB_SEARCH_ALERT_CONFIDENCE', 80),

        // Rate-limit protection. The Tavily tool retries transient HTTP failures
        // in-call; the job releases itself with exponential backoff when the AI
        // provider rate-limits, and the scanner staggers dispatch to spread load.
        'http_max_retries' => (int) env('WEB_SEARCH_HTTP_RETRIES', 3),
        'http_retry_base_ms' => (int) env('WEB_SEARCH_HTTP_RETRY_BASE_MS', 500),
        'max_retries' => (int) env('WEB_SEARCH_MAX_RETRIES', 5),
        'retry_base_delay' => (int) env('WEB_SEARCH_RETRY_BASE_DELAY', 15),
        'retry_max_delay' => (int) env('WEB_SEARCH_RETRY_MAX_DELAY', 300),
        'dispatch_spacing_ms' => (int) env('WEB_SEARCH_DISPATCH_SPACING_MS', 2000),
    ],

    /*
     * Directory of community groups (Facebook, WhatsApp, …) recommended to
     * families on their post page, plus the AI discovery that feeds it.
     */
    'social_groups' => [
        'enabled' => (bool) env('SOCIAL_GROUPS_ENABLED', true),
        'ai_provider' => env('SOCIAL_GROUPS_AI_PROVIDER', 'openai'),
        'ai_model' => env('SOCIAL_GROUPS_AI_MODEL', 'gpt-5'),
        'ai_timeout' => (int) env('SOCIAL_GROUPS_AI_TIMEOUT', 120),
        'max_steps' => (int) env('SOCIAL_GROUPS_MAX_STEPS', 8),
        'max_results' => (int) env('SOCIAL_GROUPS_MAX_RESULTS', 10),
        'min_confidence' => (int) env('SOCIAL_GROUPS_MIN_CONFIDENCE', 50),
        'default_radius_km' => (int) env('SOCIAL_GROUPS_DEFAULT_RADIUS_KM', 25),
        'recommend_limit' => (int) env('SOCIAL_GROUPS_RECOMMEND_LIMIT', 6),
        'min_recommend_rating' => (int) env('SOCIAL_GROUPS_MIN_RECOMMEND_RATING', 3),
        'outreach_limit' => (int) env('SOCIAL_GROUPS_OUTREACH_LIMIT', 20),
    ],

    'local_network' => [
        'default_radius_km' => 3,
        'radius_km_by_zone_type' => [
            'neighborhood' => 2,
            'locality' => 5,
            'municipality' => 10,
            'province' => 25,
            'country' => 25,
        ],
        'helper_lookback_months' => 18,
        'invite_cooldown_days' => 30,
        'invite_expiry_days' => 14,
        'max_suggestions' => 200,
        'active_window_days' => 30,
    ],

    'search_walks' => [
        // People in one zone before the caminatas panel highlights it as ready to organize.
        'min_group' => 3,
        // Days an open invitation letter stays valid once printed; the paper says so.
        'letter_days' => 90,
    ],

    'color_labels' => [
        '#000000' => 'Negro',
        '#FFFFFF' => 'Blanco',
        '#FFFDD0' => 'Crema',
        '#E5AA70' => 'Arena / Beige',
        '#FFD700' => 'Marrón Dorado',
        '#B5651D' => 'Marrón Madera',
        '#654321' => 'Marrón Chocolate',
        '#A52A2A' => 'Marrón Rojizo',
        '#808080' => 'Gris',
        '#C0C0C0' => 'Plata',
        // '#D2B48C' => 'Bronceado',
        // '#3D1F1F' => 'Castaño Oscuro',
        '#8099B2' => 'Azul Grisáceo',
        '#FFA500' => 'Naranja',
        '#5A3C28' => 'Marrón Oscuro',
        '#C58E55' => 'Marrón Claro / Ámbar',
        '#997C57' => 'Avellana',
        '#81878B' => 'Gris',
        '#6B8E23' => 'Verde Oliva',
        '#6495ED' => 'Azul Cielo',
        '#FF0000' => 'Rojo',
        '#00FF00' => 'Verde',
        '#0000FF' => 'Azul',
        '#FFFF00' => 'Amarillo',
        '#FFA500' => 'Naranja',
        '#800080' => 'Púrpura',
        '#00FFFF' => 'Cian',
        '#FFC0CB' => 'Rosa',
        '#808080' => 'Gris',
        '#800000' => 'Granate',
        '#008000' => 'Verde Oscuro',
        '#000080' => 'Azul Marino',
        '#B87333' => 'Cobre',
        '#4FC751' => 'Verde',
        '#6A5ACD' => 'Azul Pizarra',
    ],
    'colors' => [
        'coat' => [
            '#000000', // Black
            '#FFFFFF', // White
            '#FFFDD0', // Cream
            '#E5AA70', // Fawn
            '#FFD700', // Gold
            '#B5651D', // Light Brown
            '#654321', // Dark Brown
            '#A52A2A', // Brown
            '#808080', // Gray
            '#C0C0C0', // Silver
            // '#D2B48C', // Tan
            // '#3D1F1F', // Brindle
            '#8099B2', // Merle
        ],
        'eyes' => [
            '#5A3C28', // Deep Brown
            '#C58E55', // Light Brown / Amber
            '#997C57', // Hazel
            '#81878B', // Grey
            '#6B8E23', // Olive Green
            '#6495ED', // Sky Blue
            // Note: Bi-color / Heterochromia represents two different eye colors in one animal, not a single color
        ],
        'collar' => [
            '#000000', // Black
            '#FFFFFF', // White
            '#FF0000', // Red
            '#00FF00', // Green
            '#0000FF', // Blue
            '#FFFF00', // Yellow
            '#FFA500', // Orange
            '#800080', // Purple
            '#00FFFF', // Cyan
            '#FFC0CB', // Pink
            '#808080', // Gray
            '#800000', // Maroon
            '#008000', // Dark Green
            '#000080', // Navy
            '#FFD700', // Gold
            '#A52A2A', // Brown
        ],
    ],
    'whatsapp_support_phone' => env('BIZ_WHATSAPP_SUPPORT_PHONE', ''),

    // Account credited as causer of bulk support fixes (activity log); empty logs them without a causer.
    'support_user_email' => env('BIZ_SUPPORT_USER_EMAIL'),

    /*
     * The official WhatsApp channel of found and seen pets. It is no longer
     * available, so every invitation to join it stays hidden until it is
     * switched back on.
     */
    'whatsapp_channel' => [
        'enabled' => (bool) env('BIZ_WHATSAPP_CHANNEL_ENABLED', false),
        'url' => env('BIZ_WHATSAPP_CHANNEL_URL', ''),
    ],

    'email' => [
        'send_delay_ms' => env('BIZ_EMAIL_SEND_DELAY_MS', 1000),
        'max_per_hour' => env('BIZ_EMAIL_MAX_PER_HOUR', 90),
        'max_per_minute' => env('BIZ_EMAIL_MAX_PER_MINUTE', 5),
        'connection' => env('BIZ_EMAIL_CONNECTION', 'redis'),
        'queue' => env('BIZ_EMAIL_QUEUE', 'mail'),
        'priority_queue' => env('BIZ_EMAIL_PRIORITY_QUEUE', 'mail-priority'),
        'retry_hours' => env('BIZ_EMAIL_RETRY_HOURS', 24),
    ],

    /*
     * IDM (Identificación de Mascota), the unofficial pet document. Free.
     */
    'credential' => [
        'enabled' => env('BIZ_CREDENTIAL_ENABLED', true),
        'grace_days' => 30,

        /*
         * A document lives or dies by how well it describes the animal, and the
         * family filling it in has the pet next to them and no emergency. So the
         * IDM asks for more photos than a case does, and from named angles.
         */
        'photos' => [
            'min' => (int) env('BIZ_CREDENTIAL_PHOTOS_MIN', 4),
            'max' => (int) env('BIZ_CREDENTIAL_PHOTOS_MAX', 12),
        ],

        'draft_ttl_days' => 30,
        'reunion_invite_delay_days' => 3,
        'expiry_reminder_days' => [30, 7],
        'signed_invite_days' => 14,
    ],


    /*
     * Renewal windows granted when a post is renewed.
     *
     * Found pets always get a fixed window. Lost pets get a window that widens
     * with the age of the post: the longer a search has been running, the less
     * often the family should have to come back and renew it.
     *
     * `lost_bands` is evaluated top to bottom; the first band whose
     * `max_age_days` is greater than the post age (in days since `created_at`)
     * wins. A `null` `max_age_days` acts as the catch-all.
     */
    'renewal' => [
        'default_days' => env('BIZ_RENEWAL_DEFAULT_DAYS', 15),
        'found_days' => env('BIZ_RENEWAL_FOUND_DAYS', 15),
        'lost_bands' => [
            ['max_age_days' => 30, 'days' => 15],
            ['max_age_days' => 180, 'days' => 30],
            ['max_age_days' => 365, 'days' => 60],
            ['max_age_days' => null, 'days' => 90],
        ],
    ],


    'geo' => [
        'states' => [
            'Ciudad Autónoma de Buenos Aires' => 'Ciudad Autónoma de Buenos Aires',
            'Buenos Aires' => 'Buenos Aires',
            'Catamarca' => 'Catamarca',
            'Chaco' => 'Chaco',
            'Chubut' => 'Chubut',
            'Córdoba' => 'Córdoba',
            'Corrientes' => 'Corrientes',
            'Entre Ríos' => 'Entre Ríos',
            'Formosa' => 'Formosa',
            'Jujuy' => 'Jujuy',
            'La Pampa' => 'La Pampa',
            'La Rioja' => 'La Rioja',
            'Mendoza' => 'Mendoza',
            'Misiones' => 'Misiones',
            'Neuquén' => 'Neuquén',
            'Río Negro' => 'Río Negro',
            'Salta' => 'Salta',
            'San Juan' => 'San Juan',
            'San Luis' => 'San Luis',
            'Santa Cruz' => 'Santa Cruz',
            'Santa Fe' => 'Santa Fe',
            'Santiago del Estero' => 'Santiago del Estero',
            'Tierra del Fuego' => 'Tierra del Fuego',
            'Tucumán' => 'Tucumán',
        ],
    ],
];
