<?php

namespace Database\Factories;

use App\Enums\AiUsageContext;
use App\Models\AiUsage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AiUsage>
 */
class AiUsageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $promptTokens = $this->faker->numberBetween(500, 5000);
        $completionTokens = $this->faker->numberBetween(100, 2000);
        $credits = $this->faker->numberBetween(0, 6);

        $aiCost = round(($promptTokens + $completionTokens) / 1_000_000 * 5, 6);
        $webSearchCost = round($credits * 0.008, 6);

        return [
            'context' => $this->faker->randomElement(AiUsageContext::cases()),
            'provider' => 'openai',
            'model' => 'gpt-5',
            'prompt_tokens' => $promptTokens,
            'completion_tokens' => $completionTokens,
            'cache_read_tokens' => 0,
            'cache_write_tokens' => 0,
            'reasoning_tokens' => 0,
            'web_search_credits' => $credits,
            'ai_cost' => $aiCost,
            'web_search_cost' => $webSearchCost,
            'cost' => $aiCost + $webSearchCost,
            'currency' => 'USD',
        ];
    }
}
