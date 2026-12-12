<?php

namespace App\Http\Middleware;

use App\Services\Feed\WallFilters;
use Closure;
use Illuminate\Http\Request;
use Spatie\MarkdownResponse\Actions\DetectsMarkdownRequest;
use Spatie\MarkdownResponse\Middleware\ProvideMarkdownResponse;
use Spatie\MarkdownResponse\Support\Config;
use Symfony\Component\HttpFoundation\Response;

/**
 * The markdown version of the front wall is cached for every agent, so it
 * must never be rendered through one visitor's saved filters. Runs before
 * {@see ProvideMarkdownResponse}, which
 * rewrites the Accept header it detects by.
 */
class PlainWallForAgents
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Config::getAction('detection.detector', DetectsMarkdownRequest::class)($request) !== null) {
            $request->cookies->remove(WallFilters::COOKIE);
        }

        return $next($request);
    }
}
