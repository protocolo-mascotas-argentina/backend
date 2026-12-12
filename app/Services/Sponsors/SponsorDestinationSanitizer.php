<?php

namespace App\Services\Sponsors;

use App\Services\Links\LinkSafetyService;

/**
 * Outbound sponsor urls are stored already normalized so the redirect endpoint
 * never has to reason about what a string means.
 *
 * Only public https destinations are accepted. Anything that hides where the
 * visitor ends up — other schemes, credentials in the authority, loopback or
 * private network targets — is rejected at validation time.
 */
class SponsorDestinationSanitizer
{
    private const BLOCKED_SUFFIXES = ['.local', '.localhost', '.internal', '.test', '.invalid'];

    public function __construct(private LinkSafetyService $safety) {}

    public function normalize(?string $url): ?string
    {
        if ($url === null || trim($url) === '') {
            return null;
        }

        $normalized = $this->safety->normalize($url);

        if ($normalized === null) {
            return null;
        }

        if (! $this->hasAllowedScheme($normalized) || $this->isPrivateTarget($normalized)) {
            return null;
        }

        return $normalized;
    }

    public function isValid(?string $url): bool
    {
        return $this->normalize($url) !== null;
    }

    /**
     * WhatsApp contact links are limited to the public wa.me form so a sponsor
     * cannot smuggle an arbitrary destination through the contact button.
     */
    public function normalizeWhatsApp(?string $url): ?string
    {
        $normalized = $this->normalize($url);

        if ($normalized === null) {
            return null;
        }

        $host = $this->safety->host($normalized);

        return in_array($host, ['wa.me', 'api.whatsapp.com'], true) ? $normalized : null;
    }

    private function hasAllowedScheme(string $url): bool
    {
        $scheme = mb_strtolower((string) parse_url($url, PHP_URL_SCHEME));

        if ($scheme === 'https') {
            return true;
        }

        return $scheme === 'http' && (bool) config('sponsors.allow_insecure_destinations', false);
    }

    private function isPrivateTarget(string $url): bool
    {
        // The same switch that allows http in local development also allows the
        // local development hosts that go with it.
        if ((bool) config('sponsors.allow_insecure_destinations', false)) {
            return false;
        }

        $host = $this->safety->host($url);

        if ($host === null) {
            return true;
        }

        foreach (self::BLOCKED_SUFFIXES as $suffix) {
            if (str_ends_with($host, $suffix)) {
                return true;
            }
        }

        if (filter_var($host, FILTER_VALIDATE_IP) === false) {
            return false;
        }

        return filter_var(
            $host,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        ) === false;
    }
}
