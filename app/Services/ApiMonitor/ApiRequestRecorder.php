<?php

namespace App\Services\ApiMonitor;

use App\Enums\ApiSurface;
use App\Http\Middleware\AuthenticateExchangePartner;
use App\Models\ApiRequest;
use App\Models\ExchangePartner;
use App\Models\User;
use App\Settings\ApiMonitorSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Writes one ApiRequest row for a finished call to a watched surface,
 * including the ones refused by auth or throttling, the ones that crashed and
 * paths that matched no route. Metadata always; the body only for writes and
 * MCP calls, redacted and capped.
 */
class ApiRequestRecorder
{
    public const int BODY_LIMIT = 16384;

    private const array SKIPPED_HEADERS = [
        'authorization',
        'proxy-authorization',
        'cookie',
        'x-csrf-token',
        'x-xsrf-token',
    ];

    public function __construct(
        private ApiMonitorSettings $settings,
        private PayloadRedactor $redactor,
    ) {}

    public function record(Request $request, Response $response, float $startedAt): ?ApiRequest
    {
        $surface = ApiSurface::fromRequest($request);

        if ($surface === null || ! $this->settings->records($surface)) {
            return null;
        }

        $json = $this->jsonBody($request);

        return ApiRequest::query()->create([
            'surface' => $surface,
            'method' => $request->method(),
            'route' => $request->route()?->getName(),
            'path' => Str::limit($request->path(), 255, ''),
            'operation' => $surface === ApiSurface::Mcp ? $this->mcpOperation($json) : null,
            'status' => $response->getStatusCode(),
            'duration_ms' => max(0, (int) round((microtime(true) - $startedAt) * 1000)),
            'ip' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 255, '') ?: null,
            'exchange_partner_id' => $this->partner($request)?->id,
            'user_id' => $this->userId(),
            'query' => $this->redactor->redact($request->query()) ?: null,
            'headers' => $this->headers($request),
            'body' => $this->keepsBody($request, $surface) ? $this->body($request, $json) : null,
        ]);
    }

    private function partner(Request $request): ?ExchangePartner
    {
        $partner = $request->attributes->get(AuthenticateExchangePartner::CALLER_ATTRIBUTE);

        return $partner instanceof ExchangePartner ? $partner : null;
    }

    /**
     * Only a guard some earlier middleware already asked, so logging never
     * starts a session lookup of its own.
     */
    private function userId(): ?int
    {
        if (! Auth::hasResolvedGuards()) {
            return null;
        }

        $user = Auth::user();

        return $user instanceof User ? $user->id : null;
    }

    private function keepsBody(Request $request, ApiSurface $surface): bool
    {
        return $surface === ApiSurface::Mcp || ! in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true);
    }

    /**
     * @return array<array-key, mixed>|null
     */
    private function jsonBody(Request $request): ?array
    {
        if (! $request->isJson()) {
            return null;
        }

        $decoded = json_decode($request->getContent(), true);

        return is_array($decoded) ? $decoded : null;
    }

    /**
     * @param  array<array-key, mixed>|null  $json
     * @return array<array-key, mixed>|null
     */
    private function body(Request $request, ?array $json): ?array
    {
        $bytes = strlen($request->getContent());
        $data = $json ?? ($request->request->count() > 0 ? $request->request->all() : null);

        if ($data === null && $bytes === 0) {
            return null;
        }

        if ($data === null) {
            return ['_note' => 'Cuerpo sin formato JSON ni formulario', '_bytes' => $bytes, '_content_type' => $request->header('Content-Type')];
        }

        $redacted = $this->redactor->redact($data);
        $encoded = (string) json_encode($redacted, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        if (strlen($encoded) > self::BODY_LIMIT) {
            return ['_truncated' => true, '_bytes' => $bytes, '_preview' => mb_strcut($encoded, 0, self::BODY_LIMIT)];
        }

        return $redacted;
    }

    /**
     * @return array<string, string>
     */
    private function headers(Request $request): array
    {
        $headers = [];

        foreach ($request->headers->all() as $name => $values) {
            if (in_array($name, self::SKIPPED_HEADERS, true) || $this->redactor->isSensitive($name) || str_contains($name, 'key')) {
                continue;
            }

            $headers[$name] = Str::limit(implode(', ', array_filter($values, 'is_string')), 500);
        }

        return $headers;
    }

    /**
     * The JSON-RPC method, plus the tool name for tool calls
     * (tools/call:find_matching_pets).
     *
     * @param  array<array-key, mixed>|null  $json
     */
    private function mcpOperation(?array $json): ?string
    {
        $method = $json['method'] ?? null;

        if (! is_string($method)) {
            return null;
        }

        $tool = $json['params']['name'] ?? null;

        return Str::limit($method === 'tools/call' && is_string($tool) ? "{$method}:{$tool}" : $method, 120, '');
    }
}
