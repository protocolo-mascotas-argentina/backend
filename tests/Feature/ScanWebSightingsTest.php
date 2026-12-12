<?php

namespace Tests\Feature;

use App\Console\Commands\ScanWebSightings;
use App\Enums\WebSearchFrequency;
use App\Enums\WebSearchIntent;
use App\Jobs\SearchWebForPetJob;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\SeenPet;
use App\Models\WebSearchSchedule;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(ScanWebSightings::class)]
class ScanWebSightingsTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        config()->set('biz.web_search.enabled', true);
    }

    public function test_it_dispatches_enabled_due_schedules_per_intent(): void
    {
        Queue::fake();

        $lost = LostPet::factory()->create(['status' => PostStatus::ACTIVE->value]);
        WebSearchSchedule::factory()->forPost($lost, WebSearchIntent::Origin)->create(['enabled' => true, 'last_run_at' => null]);
        WebSearchSchedule::factory()->forPost($lost, WebSearchIntent::SeenMatch)->create(['enabled' => true, 'last_run_at' => null]);

        $this->artisan('app:scan-web-sightings')->assertSuccessful();

        Queue::assertPushed(SearchWebForPetJob::class, 2);
        Queue::assertPushed(SearchWebForPetJob::class, fn ($job): bool => $job->post->is($lost) && $job->intent === WebSearchIntent::Origin);
        Queue::assertPushed(SearchWebForPetJob::class, fn ($job): bool => $job->post->is($lost) && $job->intent === WebSearchIntent::SeenMatch);
    }

    public function test_it_skips_disabled_not_due_and_inactive(): void
    {
        Queue::fake();

        $lost = LostPet::factory()->create(['status' => PostStatus::ACTIVE->value]);
        WebSearchSchedule::factory()->forPost($lost, WebSearchIntent::Origin)->create(['enabled' => false, 'last_run_at' => null]);
        WebSearchSchedule::factory()->forPost($lost, WebSearchIntent::SeenMatch)->create([
            'enabled' => true,
            'frequency' => WebSearchFrequency::Daily,
            'last_run_at' => now()->subHours(2),
        ]);

        $expired = LostPet::factory()->create(['status' => PostStatus::EXPIRED->value]);
        WebSearchSchedule::factory()->forPost($expired, WebSearchIntent::Origin)->create(['enabled' => true, 'last_run_at' => null]);

        $this->artisan('app:scan-web-sightings')->assertSuccessful();

        Queue::assertNothingPushed();
    }

    public function test_it_honors_per_schedule_frequency(): void
    {
        Queue::fake();

        $daily = LostPet::factory()->create(['status' => PostStatus::ACTIVE->value]);
        WebSearchSchedule::factory()->forPost($daily, WebSearchIntent::Origin)->create([
            'enabled' => true,
            'frequency' => WebSearchFrequency::Daily,
            'last_run_at' => now()->subHours(2),
        ]);

        $hourly = LostPet::factory()->create(['status' => PostStatus::ACTIVE->value]);
        WebSearchSchedule::factory()->forPost($hourly, WebSearchIntent::Origin)->create([
            'enabled' => true,
            'frequency' => WebSearchFrequency::Hourly,
            'last_run_at' => now()->subHours(2),
        ]);

        $this->artisan('app:scan-web-sightings')->assertSuccessful();

        Queue::assertPushed(SearchWebForPetJob::class, 1);
        Queue::assertPushed(SearchWebForPetJob::class, fn ($job): bool => $job->post->is($hourly));
    }

    public function test_it_dispatches_lost_match_for_found_posts(): void
    {
        Queue::fake();

        $found = FoundPet::factory()->create(['status' => PostStatus::ACTIVE->value]);
        WebSearchSchedule::factory()->forPost($found, WebSearchIntent::LostMatch)->create(['enabled' => true, 'last_run_at' => null]);

        $this->artisan('app:scan-web-sightings')->assertSuccessful();

        Queue::assertPushed(SearchWebForPetJob::class, 1);
        Queue::assertPushed(SearchWebForPetJob::class, fn ($job): bool => $job->post->is($found) && $job->intent === WebSearchIntent::LostMatch);
    }

    public function test_it_never_dispatches_for_seen_posts(): void
    {
        Queue::fake();

        $seen = SeenPet::factory()->create(['status' => PostStatus::ACTIVE->value]);
        WebSearchSchedule::query()->create([
            'post_type' => $seen->getMorphClass(),
            'post_id' => $seen->getKey(),
            'pet_id' => $seen->petable_id,
            'intent' => WebSearchIntent::Origin,
            'enabled' => true,
            'frequency' => WebSearchFrequency::Daily,
            'last_run_at' => null,
        ]);

        $this->artisan('app:scan-web-sightings')->assertSuccessful();

        Queue::assertNothingPushed();
    }

    public function test_it_staggers_dispatch_with_incremental_delay(): void
    {
        Queue::fake();
        config()->set('biz.web_search.dispatch_spacing_ms', 5000);
        $this->travelTo(now());

        $lost = LostPet::factory()->create(['status' => PostStatus::ACTIVE->value]);
        WebSearchSchedule::factory()->forPost($lost, WebSearchIntent::Origin)->create(['enabled' => true, 'last_run_at' => null]);
        WebSearchSchedule::factory()->forPost($lost, WebSearchIntent::SeenMatch)->create(['enabled' => true, 'last_run_at' => null]);

        $this->artisan('app:scan-web-sightings')->assertSuccessful();

        $delays = [];
        Queue::assertPushed(SearchWebForPetJob::class, function ($job) use (&$delays): bool {
            $delays[] = $job->delay ? now()->diffInMilliseconds($job->delay) : 0;

            return true;
        });

        sort($delays);
        $this->assertEqualsWithDelta(0, $delays[0], 50);
        $this->assertEqualsWithDelta(5000, $delays[1], 50);
    }

    public function test_it_short_circuits_when_disabled(): void
    {
        config()->set('biz.web_search.enabled', false);
        Queue::fake();

        $lost = LostPet::factory()->create(['status' => PostStatus::ACTIVE->value]);
        WebSearchSchedule::factory()->forPost($lost, WebSearchIntent::Origin)->create(['enabled' => true, 'last_run_at' => null]);

        $this->artisan('app:scan-web-sightings')->assertSuccessful();

        Queue::assertNothingPushed();
    }
}
