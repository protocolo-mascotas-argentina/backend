<?php

return [

    /*
     * Hosts we trust enough to publish a link to without a human reviewing it.
     * Matching is host-or-subdomain (`m.facebook.com` matches `facebook.com`),
     * so entries must be bare registrable domains — no scheme, no `www.`.
     */
    'allowed_domains' => [
        'facebook.com',
        'fb.com',
        'fb.me',
        'fb.watch',
        'instagram.com',
        'instagr.am',
        'twitter.com',
        'x.com',
        'tiktok.com',
        'youtube.com',
        'youtu.be',
        't.me',
        'wa.me',
        'whatsapp.com',
        ...array_filter(explode(',', (string) env('BIZ_OWN_HOSTS', parse_url((string) env('APP_URL', 'http://localhost'), PHP_URL_HOST)))),
    ],

    /*
     * Never publishable. Url shorteners hide the real destination, which is the
     * whole point of the allowlist, so they are rejected outright.
     */
    'blocked_domains' => [
        'bit.ly',
        'tinyurl.com',
        't.co',
        'goo.gl',
        'is.gd',
        'cutt.ly',
        'ow.ly',
        'shorturl.at',
        'rb.gy',
        'rebrand.ly',
        's.id',
        'lnkd.in',
    ],

    /*
     * How many external links one post may carry. Keeps a case page from being
     * turned into a link farm.
     */
    'max_per_post' => 6,

    'max_url_length' => 500,

];
