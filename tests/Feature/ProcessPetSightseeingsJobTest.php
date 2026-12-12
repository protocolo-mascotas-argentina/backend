<?php

namespace Tests\Feature;

use App\Events\PetSightingMatchDetected;
use App\Jobs\ProcessPetSightseeingsJob;
use App\Models\Breed;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\PetSightseeing;
use App\Models\SeenPet;
use App\Notifications\PotentialSightingFound;
use App\Services\Comparison\SightingScanner;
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

#[CoversClass(ProcessPetSightseeingsJob::class)]
class ProcessPetSightseeingsJobTest extends TestCase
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

    private function makeSeenPet(
        float $lat = -34.56,
        float $lng = -58.41,
        array $petAttributes = [],
        array $postAttributes = []
    ): SeenPet {
        $location = Location::factory()->create([
            'lat' => $lat,
            'lng' => $lng,
        ]);

        $pet = Pet::factory()->create(array_merge([
            'species' => Species::DOG->value,
            'gender' => Gender::MALE->value,
        ], $petAttributes));

        return SeenPet::factory()->create(array_merge([
            'species' => Species::DOG->value,
            'gender' => Gender::MALE->value,
            'seen_at' => now()->subDays(3),
            'status' => PostStatus::ACTIVE->value,
            'location_id' => $location->id,
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
        ], $postAttributes));
    }

    private function runJob(int $radius = 60, int $margin = 0): void
    {
        (new ProcessPetSightseeingsJob($radius, $margin))->handle(app(SightingScanner::class));
    }

    /** @return array<string, mixed> */
    private function highMatchPetAttributes(): array
    {
        $breed = Breed::create([
            'species' => 'D',
            'name' => 'Test Breed',
            'enabled' => true,
        ]);

        return [
            'breed_id' => $breed->id,
            'size' => 3,
            'coat_color_1' => 'BLACK',
            'coat_color_2' => null,
            'coat_color_3' => null,
            'coat_length' => 2,
            'tail_length' => 1,
            'is_neutered' => 'Y',
            'collar' => 'Y',
            'collar_color' => 'RED',
            'eyes_color' => 'BROWN',
            'date_of_birth' => now()->subYears(3)->toDateString(),
        ];
    }

    public function test_creates_sightseeing_for_nearby_active_lost_and_seen_pet(): void
    {
        $lostPet = $this->makeLostPet();
        $seenPet = $this->makeSeenPet();

        $this->runJob();

        $this->assertDatabaseHas('pet_sightseeings', [
            'lost_pet_id' => $lostPet->id,
            'seen_pet_id' => $seenPet->id,
        ]);
    }

    public function test_recompares_pair_when_comparison_record_is_older_than_1_hour(): void
    {
        $lostPet = $this->makeLostPet();
        $seenPet = $this->makeSeenPet();

        PetSightseeing::create([
            'lost_pet_id' => $lostPet->id,
            'seen_pet_id' => $seenPet->id,
            'score' => 100,
            'match' => 22,
            'version' => 6,
            'distance' => 5,
        ]);

        PetSightseeing::where('lost_pet_id', $lostPet->id)
            ->where('seen_pet_id', $seenPet->id)
            ->update(['updated_at' => Carbon::now()->subHours(2)]);

        $this->runJob();

        $this->assertDatabaseCount('pet_sightseeings', 1);
        $this->assertDatabaseHas('pet_sightseeings', [
            'lost_pet_id' => $lostPet->id,
            'seen_pet_id' => $seenPet->id,
        ]);

        $updated = PetSightseeing::where('lost_pet_id', $lostPet->id)
            ->where('seen_pet_id', $seenPet->id)
            ->first();

        $this->assertTrue($updated->updated_at->gt(Carbon::now()->subMinutes(1)));
    }

    public function test_skips_pair_when_comparison_record_is_recent(): void
    {
        $lostPet = $this->makeLostPet();
        $seenPet = $this->makeSeenPet();

        PetSightseeing::create([
            'lost_pet_id' => $lostPet->id,
            'seen_pet_id' => $seenPet->id,
            'score' => 100,
            'match' => 22,
            'version' => 6,
            'distance' => 5,
        ]);

        PetSightseeing::where('lost_pet_id', $lostPet->id)
            ->where('seen_pet_id', $seenPet->id)
            ->update(['updated_at' => Carbon::now()->subMinutes(30)]);

        $this->runJob();

        $this->assertDatabaseCount('pet_sightseeings', 1);
        $this->assertDatabaseHas('pet_sightseeings', [
            'lost_pet_id' => $lostPet->id,
            'seen_pet_id' => $seenPet->id,
            'score' => 100,
        ]);
    }

    public function test_skips_pair_when_seen_pet_has_no_petable(): void
    {
        $this->makeLostPet();

        $seenPet = $this->makeSeenPet();
        $seenPet->update(['petable_id' => null, 'petable_type' => null]);

        $this->runJob();

        $this->assertDatabaseCount('pet_sightseeings', 0);
    }

    public function test_skips_pair_when_lost_pet_has_no_petable(): void
    {
        $lostPet = $this->makeLostPet();
        $lostPet->update(['petable_id' => null, 'petable_type' => null]);

        $this->makeSeenPet();

        $this->runJob();

        $this->assertDatabaseCount('pet_sightseeings', 0);
    }

    public function test_does_not_create_sightseeing_for_inactive_seen_pet(): void
    {
        $lostPet = $this->makeLostPet();
        $seenPet = $this->makeSeenPet(postAttributes: ['status' => PostStatus::EXPIRED->value]);

        $this->runJob();

        $this->assertDatabaseMissing('pet_sightseeings', [
            'lost_pet_id' => $lostPet->id,
            'seen_pet_id' => $seenPet->id,
        ]);
    }

    public function test_does_not_create_sightseeing_for_inactive_lost_pet(): void
    {
        $lostPet = $this->makeLostPet(postAttributes: ['status' => PostStatus::EXPIRED->value]);
        $seenPet = $this->makeSeenPet();

        $this->runJob();

        $this->assertDatabaseMissing('pet_sightseeings', [
            'lost_pet_id' => $lostPet->id,
            'seen_pet_id' => $seenPet->id,
        ]);
    }

    public function test_does_not_create_sightseeing_for_seen_pet_outside_radius(): void
    {
        $lostPet = $this->makeLostPet();
        // Córdoba is ~700km from Buenos Aires
        $seenPet = $this->makeSeenPet(lat: -31.42, lng: -64.18);

        $this->runJob(radius: 60);

        $this->assertDatabaseMissing('pet_sightseeings', [
            'lost_pet_id' => $lostPet->id,
            'seen_pet_id' => $seenPet->id,
        ]);
    }

    public function test_logs_activity_when_high_match_sightseeing_is_created(): void
    {
        MatchingSettings::fake(['matchThreshold' => 60]);
        $attrs = $this->highMatchPetAttributes();

        $lostPet = $this->makeLostPet(petAttributes: $attrs);
        $seenPet = $this->makeSeenPet(
            lat: $lostPet->location->lat,
            lng: $lostPet->location->lng,
            petAttributes: $attrs,
            postAttributes: ['seen_at' => now()->subHours(2)]
        );

        $this->runJob();

        $sightseeing = PetSightseeing::where('lost_pet_id', $lostPet->id)
            ->where('seen_pet_id', $seenPet->id)
            ->first();

        $this->assertNotNull($sightseeing);
        $this->assertGreaterThan(app(MatchingSettings::class)->matchThreshold, $sightseeing->match);

        $this->assertDatabaseHas('activity_log', [
            'subject_type' => PetSightseeing::class,
            'subject_id' => $sightseeing->id,
            'description' => 'detectó posible coincidencia buscado vs avistado',
        ]);
    }

    public function test_sends_telegram_notification_when_high_match_found(): void
    {
        Notification::fake();
        config(['services.telegram-bot-api.chat_id' => '123']);
        MatchingSettings::fake(['matchThreshold' => 60]);

        $attrs = $this->highMatchPetAttributes();

        $lostPet = $this->makeLostPet(petAttributes: $attrs);
        $seenPet = $this->makeSeenPet(
            lat: $lostPet->location->lat,
            lng: $lostPet->location->lng,
            petAttributes: $attrs,
            postAttributes: ['seen_at' => now()->subHours(2)]
        );

        $this->runJob();

        Notification::assertSentOnDemand(
            PotentialSightingFound::class,
            fn (PotentialSightingFound $notification): bool => $notification->petSightseeing->seen_pet_id === $seenPet->id
        );
    }

    public function test_does_not_alert_about_a_high_match_sighting_past_the_urgency_window(): void
    {
        Event::fake([PetSightingMatchDetected::class]);
        MatchingSettings::fake(['matchThreshold' => 60, 'urgentSightingHours' => 72]);

        $attrs = $this->highMatchPetAttributes();

        $lostPet = $this->makeLostPet(petAttributes: $attrs);
        $this->makeSeenPet(
            lat: $lostPet->location->lat,
            lng: $lostPet->location->lng,
            petAttributes: $attrs,
            postAttributes: ['seen_at' => now()->subDays(4)]
        );

        $this->runJob();

        $sightseeing = PetSightseeing::where('lost_pet_id', $lostPet->id)->first();
        $this->assertGreaterThan(60, $sightseeing->match);
        $this->assertNull($sightseeing->notified_at);
        Event::assertNotDispatched(PetSightingMatchDetected::class);
    }

    public function test_alerts_once_when_an_existing_pair_is_rescored_over_the_threshold(): void
    {
        Event::fake([PetSightingMatchDetected::class]);
        MatchingSettings::fake(['matchThreshold' => 60]);

        $attrs = $this->highMatchPetAttributes();

        $lostPet = $this->makeLostPet(petAttributes: $attrs);
        $seenPet = $this->makeSeenPet(
            lat: $lostPet->location->lat,
            lng: $lostPet->location->lng,
            petAttributes: $attrs,
            postAttributes: ['seen_at' => now()->subHours(2)]
        );

        PetSightseeing::create([
            'lost_pet_id' => $lostPet->id,
            'seen_pet_id' => $seenPet->id,
            'score' => 10,
            'match' => 5,
            'version' => 1,
            'distance' => 0,
        ]);
        PetSightseeing::query()->update(['updated_at' => Carbon::now()->subHours(2)]);

        $this->runJob();

        Event::assertDispatchedTimes(PetSightingMatchDetected::class, 1);
        $this->assertNotNull(PetSightseeing::first()->notified_at);

        PetSightseeing::query()->update(['updated_at' => Carbon::now()->subHours(2)]);
        $this->runJob();

        Event::assertDispatchedTimes(PetSightingMatchDetected::class, 1);
    }

    public function test_skips_recent_and_processes_stale_in_batch(): void
    {
        $lostPet = $this->makeLostPet();
        $recentSeen = $this->makeSeenPet();
        $staleSeen = $this->makeSeenPet(lat: -34.57, lng: -58.42);

        PetSightseeing::create([
            'lost_pet_id' => $lostPet->id,
            'seen_pet_id' => $recentSeen->id,
            'score' => 50,
            'match' => 10,
            'version' => 1,
            'distance' => 5,
        ]);

        PetSightseeing::create([
            'lost_pet_id' => $lostPet->id,
            'seen_pet_id' => $staleSeen->id,
            'score' => 50,
            'match' => 10,
            'version' => 1,
            'distance' => 5,
        ]);
        PetSightseeing::where('lost_pet_id', $lostPet->id)
            ->where('seen_pet_id', $staleSeen->id)
            ->update(['updated_at' => Carbon::now()->subHours(2)]);

        $this->runJob();

        $this->assertDatabaseHas('pet_sightseeings', [
            'lost_pet_id' => $lostPet->id,
            'seen_pet_id' => $recentSeen->id,
            'score' => 50,
        ]);

        $staleRecord = PetSightseeing::where('lost_pet_id', $lostPet->id)
            ->where('seen_pet_id', $staleSeen->id)
            ->first();
        $this->assertTrue($staleRecord->updated_at->gt(Carbon::now()->subMinutes(1)));
    }

    public function test_does_not_notify_when_no_seen_pets_exist(): void
    {
        Notification::fake();

        $this->makeLostPet();

        $this->runJob();

        Notification::assertNothingSent();
    }

    public function test_overlap_lock_expires_and_duplicates_are_dropped_rather_than_released(): void
    {
        $job = new ProcessPetSightseeingsJob;

        $middleware = collect($job->middleware())
            ->first(fn ($item) => $item instanceof WithoutOverlapping);

        $this->assertNotNull($middleware, 'the scanner must guard against overlapping runs');

        // expiresAfter of 0 would hold the lock forever once a worker is killed
        // mid-run, silently retiring the scanner.
        $this->assertGreaterThan($job->timeout, $middleware->expiresAfter);

        // releaseAfter of 0 would put the duplicate straight back on the queue,
        // spinning the worker on the jobs table.
        $this->assertNull($middleware->releaseAfter);
    }

    public function test_processes_lost_pets_beyond_the_first_chunk(): void
    {
        $seenPet = $this->makeSeenPet();

        $lostPets = [];

        for ($i = 0; $i < 105; $i++) {
            $lostPets[] = $this->makeLostPet();
        }

        $this->runJob();

        $this->assertDatabaseHas('pet_sightseeings', [
            'lost_pet_id' => end($lostPets)->id,
            'seen_pet_id' => $seenPet->id,
        ]);

        $this->assertSame(105, PetSightseeing::count());
    }
}
