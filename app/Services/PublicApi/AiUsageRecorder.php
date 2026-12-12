<?php

namespace App\Services\PublicApi;

use App\Models\AiUsageEvent;
use Illuminate\Support\Facades\Log;

/**
 * Lightweight, best-effort usage tracking for the public AI surfaces
 * (JSON API + MCP server). Recording never interrupts the request.
 */
class AiUsageRecorder
{
    /**
     * Filter keys worth aggregating for the admin "top filters" view.
     */
    private const TRACKED_FILTER_KEYS = ['type', 'species', 'gender', 'province', 'city'];

    /**
     * @param  array<string, mixed>|null  $filters
     */
    public function record(string $channel, string $action, ?string $ip = null, ?array $filters = null): void
    {
        try {
            AiUsageEvent::create([
                'channel' => $channel,
                'action' => $action,
                'ip_address' => $ip,
                'filters' => $this->compactFilters($filters),
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('AiUsageRecorder failed to record usage', [
                'channel' => $channel,
                'action' => $action,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * A scored agent search: the query as already redacted by the caller, and
     * what came back.
     *
     * @param  array<string, mixed>  $query
     */
    public function recordMatch(string $channel, ?string $ip, ?string $userAgent, array $query, int $resultCount, ?int $topScore): void
    {
        try {
            AiUsageEvent::create([
                'channel' => $channel,
                'action' => AiUsageEvent::ACTION_MATCH,
                'ip_address' => $ip,
                'user_agent' => $userAgent === null ? null : mb_substr($userAgent, 0, 255),
                'filters' => $query,
                'result_count' => $resultCount,
                'top_score' => $topScore,
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('AiUsageRecorder failed to record a match search', [
                'channel' => $channel,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * @param  array<string, mixed>|null  $filters
     * @return array<string, mixed>|null
     */
    private function compactFilters(?array $filters): ?array
    {
        if (empty($filters)) {
            return null;
        }

        $compact = array_intersect_key($filters, array_flip(self::TRACKED_FILTER_KEYS));

        return $compact === [] ? null : $compact;
    }
}
