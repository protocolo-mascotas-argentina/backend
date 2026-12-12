<?php

namespace App\Http\Middleware;

use App\Models\ExchangePartner;
use App\Services\Exchange\ExchangeProtocol;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets a partner platform in with its bearer key, when the key carries the
 * ability the endpoint needs and the partner is active, within its limits.
 * Every call it lets through lands in the activity log, so "what did they see"
 * has an answer.
 */
class AuthenticateExchangePartner
{
    public const string ATTRIBUTE = 'exchange_partner';

    /**
     * The partner a valid key belongs to, set even when the call is then
     * refused (paused, missing ability, over its limits), for the API log.
     */
    public const string CALLER_ATTRIBUTE = 'exchange_caller';

    /**
     * What an endpoint adds to its log line, beyond the query string.
     */
    public const string LOG_ATTRIBUTE = 'exchange_log';

    public function __construct(private ExchangeProtocol $protocol) {}

    /**
     * The partner this middleware let in, for the endpoint behind it.
     */
    public static function partner(Request $request): ExchangePartner
    {
        $partner = $request->attributes->get(self::ATTRIBUTE);

        abort_unless($partner instanceof ExchangePartner, 401);

        return $partner;
    }

    public function handle(Request $request, Closure $next, string $ability): Response
    {
        $token = $request->bearerToken() ? PersonalAccessToken::findToken($request->bearerToken()) : null;
        $partner = $token?->tokenable;

        if (! $partner instanceof ExchangePartner) {
            return $this->protocol->problem('unauthenticated', 'Falta la clave o no es válida.');
        }

        $request->attributes->set(self::CALLER_ATTRIBUTE, $partner);

        if (! $partner->isActive()) {
            return $this->protocol->problem('forbidden', 'La clave está pausada o revocada.');
        }

        if (! $token->can($ability)) {
            return $this->protocol->problem('forbidden', "La clave no tiene el permiso {$ability}.");
        }

        if ($limited = $this->limited($partner)) {
            return $limited;
        }

        if ($token->last_used_at === null || $token->last_used_at->lt(now()->subMinute())) {
            $token->forceFill(['last_used_at' => now()])->save();
            $partner->forceFill(['last_used_at' => now()])->save();
        }

        $request->attributes->set(self::ATTRIBUTE, $partner);

        $response = $next($request);

        activity('meidam')
            ->causedBy($partner)
            ->withProperties([
                'status' => $response->getStatusCode(),
                'query' => $request->query(),
                'ability' => $ability,
                ...$request->attributes->get(self::LOG_ATTRIBUTE, []),
            ])
            ->log($request->method().' /'.$request->path());

        return $response;
    }

    private function limited(ExchangePartner $partner): ?Response
    {
        $windows = [
            'minute' => [60, (int) config('biz.exchange.limits.per_minute')],
            'day' => [86400, (int) config('biz.exchange.limits.per_day')],
        ];

        foreach ($windows as $window => [$seconds, $limit]) {
            $key = "meidam:{$partner->id}:{$window}";

            if (RateLimiter::tooManyAttempts($key, $limit)) {
                $retryAfter = RateLimiter::availableIn($key);

                return $this->protocol->problem('rate-limited', "Límite por {$window} alcanzado.", headers: ['Retry-After' => (string) $retryAfter]);
            }
        }

        foreach ($windows as $window => [$seconds]) {
            RateLimiter::hit("meidam:{$partner->id}:{$window}", $seconds);
        }

        return null;
    }
}
