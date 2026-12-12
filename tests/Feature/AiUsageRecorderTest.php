<?php

namespace Tests\Feature;

use App\Ai\Tools\WebPetSearchTool;
use App\Enums\AiUsageContext;
use App\Models\WebSearchRun;
use App\Services\Ai\AiUsageRecorder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Collection;
use Laravel\Ai\Responses\Data\Meta;
use Laravel\Ai\Responses\Data\TextUsage;
use Laravel\Ai\Responses\Data\ToolCall;
use Laravel\Ai\Responses\StructuredTextResponse;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(AiUsageRecorder::class)]
class AiUsageRecorderTest extends TestCase
{
    use DatabaseTransactions;

    private function response(TextUsage $usage, Collection $toolCalls): StructuredTextResponse
    {
        $response = new StructuredTextResponse([], '{}', $usage, new Meta('openai', 'gpt-5'));
        $response->toolCalls = $toolCalls;

        return $response;
    }

    private function toolCall(string $name): ToolCall
    {
        return new ToolCall(id: fake()->uuid(), name: $name, arguments: []);
    }

    public function test_it_records_tokens_web_credits_and_cost_against_a_subject(): void
    {
        config()->set('ai_pricing.currency', 'USD');
        config()->set('ai_pricing.tavily.credits_per_search', 1);
        config()->set('ai_pricing.tavily.cost_per_credit', 0.01);
        config()->set('ai_pricing.models', [
            'openai/gpt-5' => ['input' => 2.0, 'output' => 10.0, 'cache_read' => 0, 'cache_write' => 0],
        ]);

        $run = WebSearchRun::factory()->create();
        $usage = new TextUsage(inputTokens: 1_000_000, outputTokens: 500_000);
        $response = $this->response($usage, collect([
            $this->toolCall(WebPetSearchTool::NAME),
            $this->toolCall(WebPetSearchTool::NAME),
            $this->toolCall('output_structured_data'),
        ]));

        $usageRecord = app(AiUsageRecorder::class)->record(
            AiUsageContext::WebSearch,
            $response,
            $run,
            WebPetSearchTool::NAME,
        );

        $this->assertNotNull($usageRecord);
        $this->assertDatabaseHas('ai_usages', [
            'id' => $usageRecord->id,
            'context' => AiUsageContext::WebSearch->value,
            'subject_type' => $run->getMorphClass(),
            'subject_id' => $run->id,
            'provider' => 'openai',
            'model' => 'gpt-5',
            'prompt_tokens' => 1_000_000,
            'completion_tokens' => 500_000,
            'web_search_credits' => 2,
        ]);

        // ai: 1*2 + 0.5*10 = 7.0 ; web: 2 credits * 0.01 = 0.02
        $this->assertSame('7.000000', (string) $usageRecord->ai_cost);
        $this->assertSame('0.020000', (string) $usageRecord->web_search_cost);
        $this->assertSame('7.020000', (string) $usageRecord->cost);
    }

    public function test_cached_tokens_are_stored_apart_from_the_prompt_tokens(): void
    {
        config()->set('ai_pricing.models', [
            'openai/gpt-5' => ['input' => 2.0, 'output' => 10.0, 'cache_read' => 0.5, 'cache_write' => 1.0],
        ]);

        $usage = new TextUsage(
            inputTokens: 1_300_000,
            outputTokens: 500_000,
            cacheReadInputTokens: 100_000,
            cacheWriteInputTokens: 200_000,
            reasoningTokens: 400_000,
        );

        $usageRecord = app(AiUsageRecorder::class)->record(AiUsageContext::PosterRefine, $this->response($usage, collect()));

        $this->assertNotNull($usageRecord);
        $this->assertSame(1_000_000, $usageRecord->prompt_tokens);
        $this->assertSame(500_000, $usageRecord->completion_tokens);
        $this->assertSame(100_000, $usageRecord->cache_read_tokens);
        $this->assertSame(200_000, $usageRecord->cache_write_tokens);
        $this->assertSame(400_000, $usageRecord->reasoning_tokens);
        $this->assertSame(1_800_000, $usageRecord->totalTokens());
        $this->assertSame('7.250000', (string) $usageRecord->ai_cost);
    }

    public function test_unreported_cache_and_reasoning_counts_are_stored_as_zero(): void
    {
        $usageRecord = app(AiUsageRecorder::class)->record(
            AiUsageContext::PosterRefine,
            $this->response(new TextUsage(inputTokens: 10, outputTokens: 5), collect()),
        );

        $this->assertNotNull($usageRecord);
        $this->assertSame(0, $usageRecord->cache_read_tokens);
        $this->assertSame(0, $usageRecord->cache_write_tokens);
        $this->assertSame(0, $usageRecord->reasoning_tokens);
    }

    public function test_it_records_no_web_credits_when_no_tool_is_given(): void
    {
        config()->set('ai_pricing.models', [
            'openai/gpt-5' => ['input' => 2.0, 'output' => 0, 'cache_read' => 0, 'cache_write' => 0],
        ]);

        $response = $this->response(new TextUsage(inputTokens: 1_000_000), collect());

        $usageRecord = app(AiUsageRecorder::class)->record(AiUsageContext::PosterRefine, $response);

        $this->assertNotNull($usageRecord);
        $this->assertSame(0, $usageRecord->web_search_credits);
        $this->assertSame('0.000000', (string) $usageRecord->web_search_cost);
        $this->assertSame('2.000000', (string) $usageRecord->ai_cost);
        $this->assertNull($usageRecord->subject_type);
    }
}
