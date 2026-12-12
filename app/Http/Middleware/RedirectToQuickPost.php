<?php

namespace App\Http\Middleware;

use App\Services\PhotoLookup\PhotoLookupHandoff;
use App\Settings\QuickPostSettings;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Once the quick post form is switched on, every "publicar" button that still
 * points at a wizard lands on the quick form instead, before the login wall:
 * a guest can fill it first. The wizard stays one link away (`?completo=1`),
 * and a photo search handing its photos over keeps going to the wizard, which
 * knows how to take them.
 */
class RedirectToQuickPost
{
    public function __construct(private QuickPostSettings $settings) {}

    public function handle(Request $request, Closure $next, string $kind, string $species): Response
    {
        if (! $this->settings->enabled
            || $request->has('completo')
            || $request->has(PhotoLookupHandoff::QUERY_KEY)) {
            return $next($request);
        }

        return redirect()->route('quick-post.'.$kind.'.create', ['species' => $species] + $request->only('ref'));
    }
}
