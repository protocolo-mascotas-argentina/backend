<?php

namespace App\Services\Ai;

use Laravel\Ai\Responses\Data\TextUsage;

/**
 * Turns exact token counts and Tavily credit counts into estimated monetary cost
 * using the rates configured in `config/ai_pricing.php`. Kept separate from persistence
 * so the pricing math can be unit-tested in isolation.
 */
class AiCostCalculator
{
    /**
     * Cost of the LLM token consumption for a single invocation.
     *
     * Input tokens include the cached ones, so only the uncached share is billed
     * at the input rate. Reasoning tokens are already inside the output tokens,
     * so billing them again would double.
     */
    public function tokenCost(TextUsage $usage, ?string $provider, ?string $model): float
    {
        $rates = $this->ratesFor($provider, $model);

        return round(
            $usage->uncachedInputTokens() / 1_000_000 * $rates['input']
            + $usage->outputTokens / 1_000_000 * $rates['output']
            + ($usage->cacheReadInputTokens ?? 0) / 1_000_000 * $rates['cache_read']
            + ($usage->cacheWriteInputTokens ?? 0) / 1_000_000 * $rates['cache_write'],
            6,
        );
    }

    public function webSearchCost(int $credits): float
    {
        return round($credits * (float) config('ai_pricing.tavily.cost_per_credit', 0), 6);
    }

    public function creditsPerSearch(): int
    {
        return max(0, (int) config('ai_pricing.tavily.credits_per_search', 1));
    }

    public function currency(): string
    {
        return (string) config('ai_pricing.currency', 'USD');
    }

    /**
     * @return array{input: float, output: float, cache_read: float, cache_write: float}
     */
    private function ratesFor(?string $provider, ?string $model): array
    {
        $key = trim((string) $provider).'/'.trim((string) $model);
        $models = (array) config('ai_pricing.models', []);
        $rates = $models[$key] ?? (array) config('ai_pricing.default_model', []);

        return [
            'input' => (float) ($rates['input'] ?? 0),
            'output' => (float) ($rates['output'] ?? 0),
            'cache_read' => (float) ($rates['cache_read'] ?? 0),
            'cache_write' => (float) ($rates['cache_write'] ?? 0),
        ];
    }
}
