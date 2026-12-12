<?php

namespace App\Http\Middleware;

use App\Settings\QuickPostSettings;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The quick post form exists only once it is switched on, except for staff,
 * who can try it before everyone else.
 */
class EnsureQuickPostAvailable
{
    public function __construct(private QuickPostSettings $settings) {}

    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($this->settings->enabled || $request->user()?->can('system'), 404);

        return $next($request);
    }
}
