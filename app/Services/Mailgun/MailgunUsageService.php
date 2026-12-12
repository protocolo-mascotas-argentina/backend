<?php

namespace App\Services\Mailgun;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MailgunUsageService
{
    private const CACHE_TTL_SECONDS = 300;

    public function isConfigured(): bool
    {
        return (bool) config('services.mailgun.domain') && (bool) config('services.mailgun.secret');
    }

    /**
     * Custom monthly message limit configured on the Mailgun account.
     *
     * @return array{limit: int, current: int, remaining: int, percent: float, period: string}|null
     */
    public function monthlyLimit(): ?array
    {
        if (! $this->isConfigured()) {
            return null;
        }

        return Cache::remember('mailgun.usage.monthly-limit', self::CACHE_TTL_SECONDS, function (): ?array {
            $response = $this->request('/v5/accounts/limit/custom/monthly');

            if ($response === null) {
                return null;
            }

            $limit = (int) ($response['limit'] ?? 0);
            $current = (int) ($response['current'] ?? 0);

            return [
                'limit' => $limit,
                'current' => $current,
                'remaining' => max($limit - $current, 0),
                'percent' => $limit > 0 ? round(min($current / $limit, 1) * 100, 1) : 0.0,
                'period' => (string) ($response['period'] ?? 'm'),
            ];
        });
    }

    /**
     * Messages accepted for delivery by Mailgun within the given range.
     */
    public function sentBetween(CarbonInterface $start, CarbonInterface $end): ?int
    {
        if (! $this->isConfigured()) {
            return null;
        }

        $domain = config('services.mailgun.domain');
        $cacheKey = sprintf('mailgun.usage.sent.%s.%s.%s', $domain, $start->timestamp, $end->toDateString());

        return Cache::remember($cacheKey, self::CACHE_TTL_SECONDS, function () use ($domain, $start, $end): ?int {
            $response = $this->request("/v3/{$domain}/stats/total", [
                'event' => 'accepted',
                'resolution' => 'day',
                'start' => $start->toRfc2822String(),
                'end' => $end->toRfc2822String(),
            ]);

            if ($response === null) {
                return null;
            }

            $total = 0;

            foreach ($response['stats'] ?? [] as $entry) {
                $accepted = $entry['accepted'] ?? [];
                $total += (int) ($accepted['outgoing'] ?? $accepted['total'] ?? 0);
            }

            return $total;
        });
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>|null
     */
    private function request(string $path, array $query = []): ?array
    {
        $endpoint = config('services.mailgun.endpoint', 'api.mailgun.net');

        try {
            $response = Http::withBasicAuth('api', config('services.mailgun.secret'))
                ->timeout(15)
                ->get("https://{$endpoint}{$path}", $query);
        } catch (\Throwable $exception) {
            Log::warning('Mailgun usage request failed', ['path' => $path, 'error' => $exception->getMessage()]);

            return null;
        }

        if (! $response->successful()) {
            Log::warning('Mailgun usage request returned an error', ['path' => $path, 'status' => $response->status()]);

            return null;
        }

        return $response->json();
    }
}
