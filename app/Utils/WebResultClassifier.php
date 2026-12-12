<?php

namespace App\Utils;

/**
 * Derives the social platform and the account/group a web-search result came
 * from, purely from its URL. Lets operators scrutinize which Instagram accounts,
 * Facebook groups, etc. a search surfaced, without any scraping.
 */
class WebResultClassifier
{
    /**
     * @return array{platform: string, account: ?string, domain: string}
     */
    public static function classify(string $url): array
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $host = preg_replace('/^www\./', '', $host) ?? $host;
        $path = trim((string) parse_url($url, PHP_URL_PATH), '/');
        $segments = $path === '' ? [] : explode('/', $path);

        if (self::hostMatches($host, ['instagram.com'])) {
            return [
                'platform' => 'instagram',
                'account' => self::instagramAccount($segments),
                'domain' => $host,
            ];
        }

        if (self::hostMatches($host, ['facebook.com', 'fb.com', 'm.facebook.com'])) {
            return [
                'platform' => 'facebook',
                'account' => self::facebookAccount($segments),
                'domain' => $host,
            ];
        }

        if (self::hostMatches($host, ['twitter.com', 'x.com'])) {
            return [
                'platform' => 'twitter',
                'account' => isset($segments[0]) && $segments[0] !== '' ? '@'.$segments[0] : null,
                'domain' => $host,
            ];
        }

        if (self::hostMatches($host, ['tiktok.com'])) {
            $account = isset($segments[0]) && str_starts_with($segments[0], '@') ? $segments[0] : null;

            return ['platform' => 'tiktok', 'account' => $account, 'domain' => $host];
        }

        return [
            'platform' => 'web',
            'account' => $host !== '' ? $host : null,
            'domain' => $host,
        ];
    }

    /**
     * @param  array<int, string>  $hosts
     */
    private static function hostMatches(string $host, array $hosts): bool
    {
        foreach ($hosts as $candidate) {
            if ($host === $candidate || str_ends_with($host, '.'.$candidate)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<int, string>  $segments
     */
    private static function instagramAccount(array $segments): ?string
    {
        $first = $segments[0] ?? '';

        if ($first === '' || in_array($first, ['p', 'reel', 'reels', 'stories', 'explore', 'tv'], true)) {
            return null;
        }

        return '@'.$first;
    }

    /**
     * @param  array<int, string>  $segments
     */
    private static function facebookAccount(array $segments): ?string
    {
        $first = $segments[0] ?? '';

        if ($first === 'groups' && isset($segments[1]) && $segments[1] !== '') {
            return 'grupo '.$segments[1];
        }

        if ($first === '' || in_array($first, ['photo', 'photo.php', 'permalink.php', 'watch', 'events', 'marketplace'], true)) {
            return null;
        }

        return $first;
    }
}
