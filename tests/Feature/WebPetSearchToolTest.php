<?php

namespace Tests\Feature;

use App\Ai\Tools\WebPetSearchTool;
use App\Services\WebSearch\WebSearchHitCollector;
use Illuminate\Support\Facades\Http;
use Laravel\Ai\Tools\Request;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(WebPetSearchTool::class)]
class WebPetSearchToolTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Keep retries fast in tests: no real backoff sleeps.
        config()->set('biz.web_search.http_retry_base_ms', 0);
    }

    public function test_it_returns_normalized_tavily_results(): void
    {
        config()->set('services.tavily.key', 'test-key');
        config()->set('services.tavily.url', 'https://api.tavily.com/search');

        Http::fake([
            'api.tavily.com/*' => Http::response([
                'results' => [
                    [
                        'title' => 'Perro caniche perdido en Palermo',
                        'url' => 'https://example.com/aviso-1',
                        'content' => 'Se busca caniche marrón en zona Palermo.',
                        'score' => 0.91,
                        'raw_content' => 'ignored noise',
                    ],
                    ['title' => 'Sin url', 'url' => '', 'content' => 'x', 'score' => 0.1],
                ],
            ]),
        ]);

        $output = (new WebPetSearchTool)->handle(new Request(['query' => 'caniche marrón Palermo']));
        $decoded = json_decode((string) $output, true);

        $this->assertCount(1, $decoded['results']);
        $this->assertSame('https://example.com/aviso-1', $decoded['results'][0]['url']);
        $this->assertArrayNotHasKey('raw_content', $decoded['results'][0]);
    }

    public function test_it_requests_images_and_captures_raw_output_in_the_collector(): void
    {
        config()->set('services.tavily.key', 'test-key');
        config()->set('biz.web_search.include_images', true);

        Http::fake([
            'api.tavily.com/*' => Http::response([
                'results' => [
                    ['title' => 'Aviso', 'url' => 'https://instagram.com/perdidos', 'content' => 'x', 'score' => 0.8],
                ],
                'images' => [
                    ['url' => 'https://cdn.example.com/photo.jpg', 'description' => 'perro'],
                ],
            ]),
        ]);

        $collector = app(WebSearchHitCollector::class);
        $collector->flush();

        (new WebPetSearchTool)->handle(new Request(['query' => 'perro perdido']));

        Http::assertSent(fn ($request): bool => $request['include_images'] === true);
        $this->assertCount(1, $collector->hits());
        $this->assertSame('https://instagram.com/perdidos', $collector->hits()[0]['url']);
        $this->assertCount(1, $collector->images());
        $this->assertSame('https://cdn.example.com/photo.jpg', $collector->images()[0]['url']);
        $this->assertSame('perro', $collector->images()[0]['description']);
    }

    public function test_it_returns_empty_when_api_key_missing(): void
    {
        config()->set('services.tavily.key', null);
        Http::fake();

        $output = (new WebPetSearchTool)->handle(new Request(['query' => 'algo']));

        $this->assertSame(['results' => []], json_decode((string) $output, true));
        Http::assertNothingSent();
    }

    public function test_it_swallows_api_failures(): void
    {
        config()->set('services.tavily.key', 'test-key');
        Http::fake(['api.tavily.com/*' => Http::response('boom', 500)]);

        $output = (new WebPetSearchTool)->handle(new Request(['query' => 'algo']));

        $this->assertSame(['results' => []], json_decode((string) $output, true));
    }

    public function test_it_retries_on_rate_limit_then_succeeds(): void
    {
        config()->set('services.tavily.key', 'test-key');
        config()->set('biz.web_search.http_max_retries', 3);

        Http::fake([
            'api.tavily.com/*' => Http::sequence()
                ->push('slow down', 429)
                ->push([
                    'results' => [
                        ['title' => 'Aviso', 'url' => 'https://example.com/1', 'content' => 'x', 'score' => 0.8],
                    ],
                ], 200),
        ]);

        $output = (new WebPetSearchTool)->handle(new Request(['query' => 'algo']));
        $decoded = json_decode((string) $output, true);

        $this->assertCount(1, $decoded['results']);
        $this->assertSame('https://example.com/1', $decoded['results'][0]['url']);
        Http::assertSentCount(2);
    }

    public function test_it_gives_up_after_exhausting_retries(): void
    {
        config()->set('services.tavily.key', 'test-key');
        config()->set('biz.web_search.http_max_retries', 2);

        Http::fake(['api.tavily.com/*' => Http::response('slow down', 429)]);

        $output = (new WebPetSearchTool)->handle(new Request(['query' => 'algo']));

        $this->assertSame(['results' => []], json_decode((string) $output, true));
        Http::assertSentCount(2);
    }
}
