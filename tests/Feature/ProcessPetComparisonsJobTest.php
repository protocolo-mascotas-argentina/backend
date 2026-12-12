<?php

namespace Tests\Feature;

use App\Events\PetMatchDetected;
use App\Jobs\ProcessPetComparisonsJob;
use App\Models\FoundPet;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\PetComparison;
use App\Services\Comparison\FoundPetScanner;
use App\Settings\MatchingSettings;
use App\Utils\Enums\Gender;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Species;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(ProcessPetComparisonsJob::class)]
class ProcessPetComparisonsJobTest extends TestCase
{
    use RefreshDatabase;

    private function makeLostPet(array $petAttributes = [], array $postAttributes = []): LostPet
    {
        $location = Location::factory()->create([
            'lat' => -34.55,
            'lng' => -58.40,
        ]);

        $pet = Pet::factory()->create(array_merge([
            'species' => Species::DOG->value,
            'gender' => Gender::MALE->value,
        ], $petAttributes));

        return LostPet::factory()->create(array_merge([
            'species' => Species::DOG->value,
            'gender' => Gender::MALE->value,
            'lost_at' => now()->subDays(5),
            'status' => PostStatus::ACTIVE->value,
            'location_id' => $location->id,
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
        ], $postAttributes));
    }

    private function makeFoundPet(
        float $lat = -34.56,
        float $lng = -58.41,
        array $petAttributes = [],
        array $postAttributes = []
    ): FoundPet {
        $location = Location::factory()->create([
            'lat' => $lat,
            'lng' => $lng,
        ]);

        $pet = Pet::factory()->create(array_merge([
            'species' => Species::DOG->value,
            'gender' => Gender::MALE->value,
        ], $petAttributes));

        return FoundPet::factory()->create(array_merge([
            'species' => Species::DOG->value,
            'gender' => Gender::MALE->value,
            'found_at' => now()->subDays(3),
            'status' => PostStatus::ACTIVE->value,
            'location_id' => $location->id,
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
        ], $postAttributes));
    }

    private function runJob(int $radius = 60, int $margin = 0): void
    {
        (new ProcessPetComparisonsJob($radius, $margin))->handle(app(FoundPetScanner::class));
    }

    public function test_recompares_pair_when_comparison_record_is_older_than_1_hour(): void
    {
        $lostPet = $this->makeLostPet();
        $foundPet = $this->makeFoundPet();

        PetComparison::create([
            'lost_pet_id' => $lostPet->id,
            'found_pet_id' => $foundPet->id,
            'score' => 100,
            'match' => 22,
            'version' => 6,
            'distance' => 5,
        ]);

        PetComparison::where('lost_pet_id', $lostPet->id)
            ->where('found_pet_id', $foundPet->id)
            ->update(['updated_at' => Carbon::now()->subHours(2)]);

        $this->runJob();

        $this->assertDatabaseCount('pet_comparisons', 1);

        $updated = PetComparison::where('lost_pet_id', $lostPet->id)
            ->where('found_pet_id', $foundPet->id)
            ->first();

        $this->assertNotNull($updated);
        $this->assertTrue($updated->updated_at->gt(Carbon::now()->subMinutes(1)));
    }

    public function test_skips_pair_when_comparison_record_is_recent(): void
    {
        $lostPet = $this->makeLostPet();
        $foundPet = $this->makeFoundPet();

        PetComparison::create([
            'lost_pet_id' => $lostPet->id,
            'found_pet_id' => $foundPet->id,
            'score' => 100,
            'match' => 22,
            'version' => 6,
            'distance' => 5,
        ]);

        PetComparison::where('lost_pet_id', $lostPet->id)
            ->where('found_pet_id', $foundPet->id)
            ->update(['updated_at' => Carbon::now()->subMinutes(30)]);

        $this->runJob();

        $this->assertDatabaseCount('pet_comparisons', 1);

        $comparison = PetComparison::where('lost_pet_id', $lostPet->id)
            ->where('found_pet_id', $foundPet->id)
            ->first();

        $this->assertNotNull($comparison);
        $this->assertSame(100.0, (float) $comparison->score);
        $this->assertTrue($comparison->updated_at->lt(Carbon::now()->subMinutes(1)));
    }

    public function test_overlap_middleware_uses_dont_release_and_expire_after(): void
    {
        $job = new ProcessPetComparisonsJob;

        $middleware = $job->middleware();

        $this->assertCount(1, $middleware);
        $this->assertInstanceOf(WithoutOverlapping::class, $middleware[0]);
        $this->assertNull($middleware[0]->releaseAfter, 'Middleware must not release on overlap');
        $this->assertSame($job->timeout + 60, $middleware[0]->expiresAfter);
    }

    /**
     * The worker runs with --tries=1, but a dropped MySQL connection kills the
     * worker mid-run and the reserved row then fails on the very next attempt,
     * losing the whole engine pass. The job overrides the worker so a blip
     * costs a retry instead.
     */
    public function test_job_allows_retries_so_a_dropped_connection_does_not_lose_the_run(): void
    {
        $job = new ProcessPetComparisonsJob;

        $this->assertGreaterThan(1, $job->tries);
    }

    public function test_dispatches_pet_match_detected_event_for_fresh_high_match(): void
    {
        MatchingSettings::fake(['matchThreshold' => -1]);
        Notification::fake();
        Event::fake([PetMatchDetected::class]);

        $lostPet = $this->makeLostPet();
        $foundPet = $this->makeFoundPet();

        $this->runJob();

        Event::assertDispatched(
            PetMatchDetected::class,
            fn (PetMatchDetected $event) => $event->petComparison->lost_pet_id === $lostPet->id
                && $event->petComparison->found_pet_id === $foundPet->id
        );
    }

    public function test_does_not_dispatch_pet_match_detected_event_for_already_notified_comparison(): void
    {
        MatchingSettings::fake(['matchThreshold' => -1]);
        Notification::fake();
        Event::fake([PetMatchDetected::class]);

        $lostPet = $this->makeLostPet();
        $foundPet = $this->makeFoundPet();

        PetComparison::create([
            'lost_pet_id' => $lostPet->id,
            'found_pet_id' => $foundPet->id,
            'score' => 100,
            'match' => 90,
            'version' => 6,
            'distance' => 5,
            'notified_at' => now()->subDay(),
        ]);

        PetComparison::where('lost_pet_id', $lostPet->id)
            ->where('found_pet_id', $foundPet->id)
            ->update(['updated_at' => Carbon::now()->subHours(2)]);

        $this->runJob();

        Event::assertNotDispatched(PetMatchDetected::class);
    }

    public function test_dispatches_once_when_an_existing_comparison_crosses_the_threshold_on_rescore(): void
    {
        MatchingSettings::fake(['matchThreshold' => -1]);
        Notification::fake();
        Event::fake([PetMatchDetected::class]);

        $lostPet = $this->makeLostPet();
        $foundPet = $this->makeFoundPet();

        PetComparison::create([
            'lost_pet_id' => $lostPet->id,
            'found_pet_id' => $foundPet->id,
            'score' => 0,
            'match' => 0,
            'version' => 1,
            'distance' => 5,
        ]);
        PetComparison::query()->update(['updated_at' => Carbon::now()->subHours(2)]);

        $this->runJob();

        Event::assertDispatchedTimes(PetMatchDetected::class, 1);
        $this->assertNotNull(PetComparison::first()->notified_at);

        PetComparison::query()->update(['updated_at' => Carbon::now()->subHours(2)]);
        $this->runJob();

        Event::assertDispatchedTimes(PetMatchDetected::class, 1);
    }
}
