<?php

namespace Tests\Feature;

use App\Ai\Agents\PetOriginSearchAgent;
use App\Enums\WebSearchIntent;
use App\Enums\WebSearchRunStatus;
use App\Jobs\SearchWebForPetJob;
use App\Models\LostPet;
use App\Models\User;
use App\Services\AiCredits\AiGate;
use App\Services\WebSearch\FindPetOnWebService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Ai\Exceptions\RateLimitedException;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(SearchWebForPetJob::class)]
class SearchWebForPetJobTest extends TestCase
{
    use DatabaseTransactions;

    public function test_it_records_a_completed_run_and_stamps_the_schedule(): void
    {
        PetOriginSearchAgent::fake([[
            'candidates' => [[
                'url' => 'https://instagram.com/p/xyz',
                'title' => 'Perro perdido',
                'confidence' => 82,
            ]],
        ]]);

        $post = LostPet::factory()->create();

        (new SearchWebForPetJob($post, WebSearchIntent::Origin))->handle(app(FindPetOnWebService::class), app(AiGate::class));

        $this->assertNotNull($post->scheduleFor(WebSearchIntent::Origin)->fresh()->last_run_at);
        $this->assertDatabaseHas('web_search_runs', [
            'post_type' => $post->getMorphClass(),
            'post_id' => $post->getKey(),
            'intent' => WebSearchIntent::Origin->value,
            'status' => WebSearchRunStatus::Completed->value,
            'source' => 'scheduled',
            'candidates_found' => 1,
        ]);
    }

    public function test_it_records_a_failed_run_without_throwing(): void
    {
        $post = LostPet::factory()->create();
        $admin = User::factory()->create();

        $service = $this->createStub(FindPetOnWebService::class);
        $service->method('run')->willThrowException(new \RuntimeException('agent boom'));

        (new SearchWebForPetJob($post, WebSearchIntent::SeenMatch, 'manual', $admin->id))->handle($service, app(AiGate::class));

        $this->assertNotNull($post->scheduleFor(WebSearchIntent::SeenMatch)->fresh()->last_run_at);
        $this->assertDatabaseHas('web_search_runs', [
            'post_type' => $post->getMorphClass(),
            'post_id' => $post->getKey(),
            'intent' => WebSearchIntent::SeenMatch->value,
            'status' => WebSearchRunStatus::Failed->value,
            'source' => 'manual',
            'triggered_by' => $admin->id,
        ]);
    }

    public function test_it_releases_and_records_no_run_when_rate_limited_before_exhaustion(): void
    {
        config()->set('biz.web_search.max_retries', 5);

        $post = LostPet::factory()->create();
        $service = $this->createStub(FindPetOnWebService::class);
        $service->method('run')->willThrowException(RateLimitedException::forProvider('openai'));

        try {
            (new SearchWebForPetJob($post, WebSearchIntent::Origin))->handle($service, app(AiGate::class));
            $this->fail('Expected RateLimitedException to bubble up so the worker retries.');
        } catch (RateLimitedException) {
            // expected: job rethrows to be released with backoff
        }

        $this->assertDatabaseCount('web_search_runs', 0);
        $this->assertNull($post->scheduleFor(WebSearchIntent::Origin)->fresh()->last_run_at);
    }

    public function test_it_fails_gracefully_when_rate_limiting_persists(): void
    {
        config()->set('biz.web_search.max_retries', 1);

        $post = LostPet::factory()->create();
        $service = $this->createStub(FindPetOnWebService::class);
        $service->method('run')->willThrowException(RateLimitedException::forProvider('openai'));

        (new SearchWebForPetJob($post, WebSearchIntent::Origin))->handle($service, app(AiGate::class));

        $this->assertNotNull($post->scheduleFor(WebSearchIntent::Origin)->fresh()->last_run_at);
        $this->assertDatabaseHas('web_search_runs', [
            'post_type' => $post->getMorphClass(),
            'post_id' => $post->getKey(),
            'intent' => WebSearchIntent::Origin->value,
            'status' => WebSearchRunStatus::Failed->value,
        ]);
    }

    public function test_backoff_grows_exponentially_and_caps(): void
    {
        config()->set('biz.web_search.max_retries', 5);
        config()->set('biz.web_search.retry_base_delay', 15);
        config()->set('biz.web_search.retry_max_delay', 300);

        $post = LostPet::factory()->create();

        $this->assertSame(
            [15, 45, 135, 300],
            (new SearchWebForPetJob($post, WebSearchIntent::Origin))->backoff(),
        );
    }
}
