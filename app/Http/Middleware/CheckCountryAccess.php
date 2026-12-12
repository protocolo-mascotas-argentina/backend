<?php

namespace App\Http\Middleware;

use App\Services\Exchange\ExchangeProtocol;
use App\Services\Geoip\GeoipService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class CheckCountryAccess
{
    public function __construct(
        protected GeoipService $geoipService
    ) {}

    /**
     * Handle an incoming request.
     *
     * @return mixed
     */
    public function handle(Request $request, Closure $next): Response
    {
        // 1. Feature disabled check
        if (! config('geoip.enabled')) {
            return $next($request);
        }

        // 2. Authenticated user bypass
        if ($request->user()) {
            return $next($request);
        }

        // 3. Public AI/agent API surface bypass (open to the world by design)
        if ($this->isPublicAiSurface($request)) {
            return $next($request);
        }

        // 3b. MEIDAM-AR Intercambio: partner platforms call from their own servers,
        // wherever those are hosted; their keys are the gate.
        if (ExchangeProtocol::isExchangeRequest($request)) {
            return $next($request);
        }

        // 4. Crawler/Bot bypass (SEO, social media, and live-retrieval AI agents)
        if ($this->isCrawler($request)) {
            return $next($request);
        }

        // 5. Get client IP
        $clientIp = $request->ip();

        // 6. Bypass IP check (development/whitelisted IPs)
        if (in_array($clientIp, config('geoip.bypass_ips', []), true)) {
            return $next($request);
        }

        // 7. Testing mode bypass
        if (config('geoip.testing_mode')) {
            return $next($request);
        }

        // 8. Country check via service
        if (! $this->geoipService->isCountryAllowed($clientIp)) {
            return $this->handleBlockedAccess($request, $clientIp);
        }

        return $next($request);
    }

    /**
     * Detect if the request is from a crawler/bot.
     */
    protected function isCrawler(Request $request): bool
    {
        $userAgent = strtolower($request->userAgent() ?? '');

        // List of common crawler user agent patterns
        $crawlerPatterns = [
            'facebookexternalhit', // Facebook crawler
            'facebot',             // Facebook bot
            'twitterbot',          // Twitter crawler
            'linkedinbot',         // LinkedIn crawler
            'whatsapp',            // WhatsApp crawler
            'telegrambot',         // Telegram bot
            'googlebot',           // Google crawler
            'bingbot',             // Bing crawler
            'slackbot',            // Slack bot
            'discordbot',          // Discord bot
            'applebot',            // Apple bot
            'baiduspider',         // Baidu crawler
            'yandexbot',           // Yandex crawler
            'duckduckbot',         // DuckDuckGo crawler
            'mj12bot',             // Majestic crawler
            'ahrefsbot',           // Ahrefs crawler
            'semrushbot',          // SEMrush crawler
            'dotbot',              // Moz crawler
            'rogerbot',            // Moz crawler
            'screaming frog',      // Screaming Frog SEO spider
            'pinterest',           // Pinterest bot
            'tumblr',              // Tumblr bot
            // Live-retrieval AI agents (allowed; training crawlers like GPTBot stay blocked)
            'claudebot',           // Anthropic Claude crawler
            'claude-web',          // Anthropic Claude live retrieval
            'anthropic-ai',        // Anthropic user agent
            'perplexitybot',       // Perplexity crawler
            'perplexity-user',     // Perplexity live retrieval
            'chatgpt-user',        // ChatGPT live retrieval (browsing)
            'oai-searchbot',       // OpenAI search live retrieval
        ];

        foreach ($crawlerPatterns as $pattern) {
            if (str_contains($userAgent, $pattern)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Detect requests to the public, unauthenticated AI/agent surfaces.
     *
     * The public read API (`/api/v1/*`) and MCP server (`/mcp`) are open to the
     * world by design (no auth, IP rate-limited, contact masked, coords fuzzed),
     * so they must not be geo-restricted; neither are the files that describe
     * them (robots.txt, llms.txt).
     */
    protected function isPublicAiSurface(Request $request): bool
    {
        return $request->is('api/v1', 'api/v1/*', 'mcp', 'mcp/*', 'robots.txt', 'llms.txt', '.well-known/llms.txt');
    }

    /**
     * Handle blocked access for non-allowed countries.
     */
    protected function handleBlockedAccess(Request $request, string $ip): Response
    {
        // Log the blocked attempt
        Log::info('Country access blocked', [
            'ip' => $ip,
            'country' => $this->geoipService->getCountryCode($ip),
            'url' => $request->fullUrl(),
            'user_agent' => $request->userAgent(),
        ]);

        // Return 451 status (Unavailable For Legal Reasons)
        return response()->view('errors.451', [], 451);
    }
}
