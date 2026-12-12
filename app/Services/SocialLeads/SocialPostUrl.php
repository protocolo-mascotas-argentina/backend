<?php

namespace App\Services\SocialLeads;

/**
 * Reads a social network post link into the one form we store: https,
 * lowercase host without "www."/"m.", no fragment and no tracking
 * parameters, so the same post attached twice is recognised. Only Facebook
 * and Instagram links are accepted.
 */
class SocialPostUrl
{
    /**
     * @var array<string, array<int, string>> platform => hosts (and their subdomains)
     */
    private const HOSTS = [
        'facebook' => ['facebook.com', 'fb.com', 'fb.watch'],
        'instagram' => ['instagram.com'],
    ];

    /**
     * Query parameters that point at the post itself; everything else
     * (fbclid, __cft__, mibextid, ref…) is tracking and dropped.
     */
    private const KEPT_PARAMS = ['story_fbid', 'fbid', 'id', 'multi_permalinks', 'v', 'set', 'p'];

    public function __construct(
        public readonly string $url,
        public readonly string $platform,
    ) {}

    public static function parse(?string $input): ?self
    {
        $parts = parse_url(trim((string) $input));

        if (! is_array($parts) || ! in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true) || empty($parts['host'])) {
            return null;
        }

        $host = strtolower($parts['host']);
        $platform = self::platformOf($host);

        if ($platform === null || isset($parts['user']) || isset($parts['port'])) {
            return null;
        }

        $host = (string) preg_replace('/^(www|m|mobile|web)\./', '', $host);
        $path = $parts['path'] ?? '/';

        parse_str($parts['query'] ?? '', $query);
        $kept = array_intersect_key($query, array_flip(self::KEPT_PARAMS));
        ksort($kept);

        $url = 'https://'.$host.$path.($kept === [] ? '' : '?'.http_build_query($kept));

        if ($path === '/' && $kept === []) {
            return null;
        }

        return new self($url, $platform);
    }

    public function hash(): string
    {
        return hash('sha256', $this->url);
    }

    private static function platformOf(string $host): ?string
    {
        foreach (self::HOSTS as $platform => $hosts) {
            foreach ($hosts as $allowed) {
                if ($host === $allowed || str_ends_with($host, '.'.$allowed)) {
                    return $platform;
                }
            }
        }

        return null;
    }
}
