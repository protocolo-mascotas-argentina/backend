<?php

namespace App\Services\Ai;

use App\Enums\AiUsageContext;
use App\Models\AiUsage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Laravel\Ai\Responses\TextResponse;

/**
 * Persists an {@see AiUsage} record from a completed AI agent response, pairing
 * the provider's exact token counts with any Tavily searches the run triggered
 * and the estimated cost of both.
 */
class AiUsageRecorder
{
    public function __construct(private AiCostCalculator $calculator) {}

    /**
     * Record the token and web-search cost of one agent invocation.
     *
     * @param  string|null  $webSearchTool  name of the Tavily tool to count calls of; null when the context uses no web search
     */
    public function record(
        AiUsageContext $context,
        TextResponse $response,
        ?Model $subject = null,
        ?string $webSearchTool = null,
    ): ?AiUsage {
        try {
            $usage = $response->usage;
            $provider = $response->meta->provider;
            $model = $response->meta->model;

            $credits = $webSearchTool === null
                ? 0
                : $this->countSearches($response, $webSearchTool) * $this->calculator->creditsPerSearch();

            $aiCost = $this->calculator->tokenCost($usage, $provider, $model);
            $webSearchCost = $this->calculator->webSearchCost($credits);

            return AiUsage::create([
                'context' => $context,
                'subject_type' => $subject?->getMorphClass(),
                'subject_id' => $subject?->getKey(),
                'provider' => $provider,
                'model' => $model,
                'prompt_tokens' => $usage->uncachedInputTokens(),
                'completion_tokens' => $usage->outputTokens,
                'cache_read_tokens' => $usage->cacheReadInputTokens ?? 0,
                'cache_write_tokens' => $usage->cacheWriteInputTokens ?? 0,
                'reasoning_tokens' => $usage->reasoningTokens ?? 0,
                'web_search_credits' => $credits,
                'ai_cost' => $aiCost,
                'web_search_cost' => $webSearchCost,
                'cost' => round($aiCost + $webSearchCost, 6),
                'currency' => $this->calculator->currency(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Failed to record AI usage: '.$e->getMessage());

            return null;
        }
    }

    private function countSearches(TextResponse $response, string $webSearchTool): int
    {
        return $response->toolCalls
            ->filter(fn ($call): bool => ($call->name ?? null) === $webSearchTool)
            ->count();
    }
}
