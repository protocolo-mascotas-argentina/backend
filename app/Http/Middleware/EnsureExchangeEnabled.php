<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * MEIDAM-AR Intercambio stays invisible, discovery file included, until the
 * exchange is switched on.
 */
class EnsureExchangeEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(config('biz.exchange.enabled'), 404);

        return $next($request);
    }
}
