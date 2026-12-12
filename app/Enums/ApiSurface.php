<?php

namespace App\Enums;

use Illuminate\Http\Request;

/**
 * The outside-facing doors the API request log watches. Our own frontend's
 * JSON endpoints and the CSP report sink are not among them.
 */
enum ApiSurface: string
{
    case Meidam = 'meidam';
    case PublicApi = 'public_api';
    case Mcp = 'mcp';
    case Webhook = 'webhook';

    /**
     * Matched routes under /api that serve our own pages, not outside callers.
     */
    private const array INTERNAL_PREFIXES = [
        'api/buscar',
        'api/csp-report',
        'api/csrf-token',
        'api/ebooks/',
        'api/explorar/',
        'api/feed',
        'api/inicio/',
        'api/listing/',
        'api/mascota/',
        'api/pets',
        'api/pet-matches',
        'api/seguimiento/',
        'api/submissions/',
        'api/tinder/',
        'api/user',
    ];

    private const array WEBHOOK_PREFIXES = [
        'api/extraviados',
        'api/mail/',
        'api/webhooks/',
    ];

    public function label(): string
    {
        return match ($this) {
            self::Meidam => 'MEIDAM-AR (socios)',
            self::PublicApi => 'API pública',
            self::Mcp => 'MCP',
            self::Webhook => 'Webhooks',
        };
    }

    /**
     * Cheap check run on every request, before routing: could this path belong
     * to a watched surface at all?
     */
    public static function mayCover(Request $request): bool
    {
        $path = $request->path();

        return str_starts_with($path, 'api/')
            || str_starts_with($path, 'meidam/')
            || $path === 'mcp'
            || str_starts_with($path, 'mcp/')
            || str_starts_with($path, '.well-known/meidam');
    }

    /**
     * The surface a finished request belongs to, or null when it is not watched.
     * Paths under /api that matched no route count as public API probing.
     */
    public static function fromRequest(Request $request): ?self
    {
        $path = $request->path();

        if (str_starts_with($path, 'meidam/') || str_starts_with($path, '.well-known/meidam')) {
            return self::Meidam;
        }

        if ($path === 'mcp' || str_starts_with($path, 'mcp/')) {
            return self::Mcp;
        }

        if (! str_starts_with($path, 'api/')) {
            return null;
        }

        if (str_starts_with($path, 'api/v1/')) {
            return self::PublicApi;
        }

        foreach (self::WEBHOOK_PREFIXES as $prefix) {
            if (str_starts_with($path, $prefix)) {
                return self::Webhook;
            }
        }

        if ($request->route() === null) {
            return self::PublicApi;
        }

        foreach (self::INTERNAL_PREFIXES as $prefix) {
            if (str_starts_with($path, $prefix)) {
                return null;
            }
        }

        return self::PublicApi;
    }
}
