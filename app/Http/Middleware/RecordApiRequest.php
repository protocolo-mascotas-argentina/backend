<?php

namespace App\Http\Middleware;

use App\Enums\ApiSurface;
use App\Services\ApiMonitor\ApiRequestRecorder;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Global, so it sees API calls the throttle, partner auth or router turn
 * away. Writes after the response is sent; a logging failure is reported
 * and never reaches the caller.
 */
class RecordApiRequest
{
    private const string STARTED_AT = 'api_monitor_started_at';

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (ApiSurface::mayCover($request)) {
            $request->attributes->set(self::STARTED_AT, microtime(true));
        }

        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        $startedAt = $request->attributes->get(self::STARTED_AT);

        if (! is_float($startedAt)) {
            return;
        }

        try {
            app(ApiRequestRecorder::class)->record($request, $response, $startedAt);
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
