<?php

namespace Tests\Unit;

use App\Services\Ai\AiCostCalculator;
use Laravel\Ai\Responses\Data\TextUsage;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(AiCostCalculator::class)]
class AiCostCalculatorTest extends TestCase
{
    private function calculator(): AiCostCalculator
    {
        return new AiCostCalculator;
    }

    public function test_it_prices_tokens_from_the_matching_model_rates(): void
    {
        config()->set('ai_pricing.models', [
            'openai/gpt-5' => [
                'input' => 2.0,      // per 1M prompt tokens
                'output' => 10.0,    // per 1M completion tokens
                'cache_read' => 0.5,
                'cache_write' => 1.0,
            ],
        ]);

        $usage = new TextUsage(
            inputTokens: 1_300_000,
            outputTokens: 500_000,
            cacheReadInputTokens: 100_000,
            cacheWriteInputTokens: 200_000,
            reasoningTokens: 400_000,
        );

        // input includes the 0.3M cached, output includes the 0.4M reasoning:
        // 1*2 + 0.5*10 + 0.1*0.5 + 0.2*1.0 = 2 + 5 + 0.05 + 0.2 = 7.25
        $this->assertSame(7.25, $this->calculator()->tokenCost($usage, 'openai', 'gpt-5'));
    }

    public function test_it_falls_back_to_the_default_model_rates_when_unknown(): void
    {
        config()->set('ai_pricing.models', []);
        config()->set('ai_pricing.default_model', [
            'input' => 3.0,
            'output' => 6.0,
            'cache_read' => 0,
            'cache_write' => 0,
        ]);

        $usage = new TextUsage(inputTokens: 1_000_000, outputTokens: 1_000_000);

        $this->assertSame(9.0, $this->calculator()->tokenCost($usage, 'anthropic', 'claude-x'));
    }

    public function test_it_prices_tavily_credits(): void
    {
        config()->set('ai_pricing.tavily.cost_per_credit', 0.008);

        $this->assertSame(0.048, $this->calculator()->webSearchCost(6));
        $this->assertSame(0.0, $this->calculator()->webSearchCost(0));
    }
}
