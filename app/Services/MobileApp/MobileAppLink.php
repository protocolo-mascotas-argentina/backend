<?php

namespace App\Services\MobileApp;

use Illuminate\Http\Request;

/**
 * Links between the site and the offline phone app (mm-mobile). The app opens the site
 * with `?from=app&return=<its own url>`; only urls on the app's own origin are kept as
 * the way back, so the "volver a la app" bar can never send people somewhere else.
 */
class MobileAppLink
{
    public const string FROM_PARAMETER = 'from';

    public const string FROM_VALUE = 'app';

    public const string RETURN_PARAMETER = 'return';

    public function url(): string
    {
        return rtrim((string) config('services.mobile_app.url'), '/').'/';
    }

    /**
     * Where "volver a la app" should go for a visitor who arrived on this request from
     * the app, or null when the request did not come from it.
     */
    public function returnUrlFrom(Request $request): ?string
    {
        if ($request->query(self::FROM_PARAMETER) === self::FROM_VALUE) {
            $return = $request->query(self::RETURN_PARAMETER);

            return is_string($return) && $this->isAppUrl($return) ? $return : $this->url();
        }

        $referer = $request->headers->get('referer');

        if (is_string($referer) && $this->isAppUrl($referer)) {
            return $this->url();
        }

        return null;
    }

    public function isAppUrl(string $url): bool
    {
        $app = parse_url($this->url());
        $candidate = parse_url($url);

        if (! is_array($app) || ! is_array($candidate)) {
            return false;
        }

        if (isset($candidate['user']) || isset($candidate['pass'])) {
            return false;
        }

        return strtolower($candidate['scheme'] ?? '') === strtolower($app['scheme'] ?? '')
            && strtolower($candidate['host'] ?? '') === strtolower($app['host'] ?? '')
            && ($candidate['port'] ?? null) === ($app['port'] ?? null);
    }
}
