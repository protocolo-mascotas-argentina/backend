<?php

namespace App\Services\Links;

use App\Utils\Enums\LinkPlatform;
use App\Utils\Enums\LinkStatus;
use App\Utils\Enums\LinkVisibility;

/**
 * Everything we decide about an external url before it touches the database:
 * whether it is a url we can safely offer at all, where it really points, and
 * whether it can go public without a moderator looking at it.
 *
 * The rules are deliberately host based. A visitor leaving the site must be
 * told the true destination host, so anything that obscures it (credentials in
 * the url, url shorteners, non-http schemes) is rejected instead of published.
 */
class LinkSafetyService
{
    /**
     * Canonical form of a url, or null when it can never be published.
     */
    public function normalize(string $url): ?string
    {
        $url = trim(preg_replace('/[\x00-\x1F\x7F\s]+/u', '', $url) ?? '');

        if ($url === '') {
            return null;
        }

        if (! preg_match('#^[a-zA-Z][a-zA-Z0-9+.-]*://#', $url)) {
            $url = 'https://'.ltrim($url, '/');
        }

        $parts = parse_url($url);

        if ($parts === false || ! isset($parts['scheme'], $parts['host'])) {
            return null;
        }

        if (! in_array(mb_strtolower($parts['scheme']), ['http', 'https'], true)) {
            return null;
        }

        // `https://facebook.com@evil.example` reads as Facebook but resolves to
        // evil.example. We refuse rather than silently publish the real host.
        if (isset($parts['user']) || isset($parts['pass'])) {
            return null;
        }

        $host = rtrim(mb_strtolower($parts['host']), '.');

        if ($host === '' || ! str_contains($host, '.') || ! preg_match('/^[a-z0-9.-]+$/', $host)) {
            return null;
        }

        $normalized = mb_strtolower($parts['scheme']).'://'.$host;

        if (isset($parts['port']) && ! in_array((int) $parts['port'], [80, 443], true)) {
            return null;
        }

        $normalized .= $parts['path'] ?? '';

        if (isset($parts['query']) && $parts['query'] !== '') {
            $normalized .= '?'.$parts['query'];
        }

        if (isset($parts['fragment']) && $parts['fragment'] !== '') {
            $normalized .= '#'.$parts['fragment'];
        }

        if (mb_strlen($normalized) > (int) config('links.max_url_length', 500)) {
            return null;
        }

        return $normalized;
    }

    public function host(string $url): ?string
    {
        $host = mb_strtolower((string) parse_url($url, PHP_URL_HOST));
        $host = rtrim($host, '.');

        return $host === '' ? null : $host;
    }

    /**
     * Host without the `www.` prefix — what we show the visitor as destination.
     */
    public function displayHost(string $url): ?string
    {
        $host = $this->host($url);

        return $host === null ? null : (preg_replace('/^www\./', '', $host) ?? $host);
    }

    public function classify(string $url): LinkPlatform
    {
        return LinkPlatform::fromUrl($url);
    }

    public function isBlocked(string $url): bool
    {
        return $this->hostMatchesAny($url, (array) config('links.blocked_domains', []));
    }

    public function isAllowed(string $url): bool
    {
        return ! $this->isBlocked($url)
            && $this->hostMatchesAny($url, (array) config('links.allowed_domains', []));
    }

    /**
     * Status and visibility a url earns on its own, before human review.
     *
     * @return array{status: LinkStatus, visibility: LinkVisibility}
     */
    public function evaluate(string $url): array
    {
        if ($this->isBlocked($url)) {
            return [
                'status' => LinkStatus::UNSAFE,
                'visibility' => LinkVisibility::VISIBILITY_PRIVATE,
            ];
        }

        if ($this->isAllowed($url)) {
            return [
                'status' => LinkStatus::SAFE,
                'visibility' => LinkVisibility::VISIBILITY_PUBLIC,
            ];
        }

        return [
            'status' => LinkStatus::UNVERIFIED,
            'visibility' => LinkVisibility::VISIBILITY_PRIVATE,
        ];
    }

    /**
     * @param  array<int, string>  $domains
     */
    private function hostMatchesAny(string $url, array $domains): bool
    {
        $host = $this->host($url);

        if ($host === null) {
            return false;
        }

        foreach ($domains as $domain) {
            $domain = rtrim(mb_strtolower(trim($domain)), '.');

            if ($domain === '') {
                continue;
            }

            if ($host === $domain || str_ends_with($host, '.'.$domain)) {
                return true;
            }
        }

        return false;
    }
}
