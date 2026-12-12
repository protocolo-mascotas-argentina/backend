<?php

namespace App\Settings;

use App\Enums\ApiSurface;
use Spatie\LaravelSettings\Settings;

/**
 * What the API request log at /admin/sistema/api records, switched from that
 * screen. On at deploy: it only reads traffic, and only system staff see it.
 */
class ApiMonitorSettings extends Settings
{
    public bool $enabled;

    public bool $logMeidam;

    public bool $logPublicApi;

    public bool $logMcp;

    public bool $logWebhooks;

    /**
     * Days a raw request row is kept before pruning; the daily rollup stays.
     */
    public int $retentionDays;

    public static function group(): string
    {
        return 'api_monitor';
    }

    public function records(ApiSurface $surface): bool
    {
        if (! $this->enabled) {
            return false;
        }

        return match ($surface) {
            ApiSurface::Meidam => $this->logMeidam,
            ApiSurface::PublicApi => $this->logPublicApi,
            ApiSurface::Mcp => $this->logMcp,
            ApiSurface::Webhook => $this->logWebhooks,
        };
    }
}
