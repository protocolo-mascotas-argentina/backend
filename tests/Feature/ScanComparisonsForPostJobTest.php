<?php

namespace Tests\Feature;

use App\Actions\CompletePetAttributes;
use App\Console\Kernel;
use App\Events\FoundPostActivated;
use App\Events\LostPostActivated;
use App\Jobs\CompletePetAttributesJob;
use App\Jobs\ScanComparisonsForPostJob;
use App\Listeners\ScanComparisonsOnPostActivated;
use App\Models\FoundPet;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\Pet;
use App\Services\Comparison\FoundPetScanner;
use App\Settings\MatchingSettings;
use App\Utils\Enums\Gender;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Species;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(ScanComparisonsForPostJob::class)]
#[CoversClass(FoundPetScanner::class)]
#[CoversClass(ScanComparisonsOnPostActivated::class)]
#[CoversClass(Kernel::class)]
class ScanComparisonsForPostJobTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        MatchingSettings::fake(['matchThreshold' => 80]);
        config(['biz.photo_similarity.enabled' => false]);
    }

    private function lostPetAt(float $lat, float $lng, array $postAttributes = []): LostPet
    {
        $pet = Pet::factory()->create(['species' => Species::DOG->value, 'gender' => Gender::MALE->value]);

        return LostPet::factory()->create(array_merge([
            'species' => Species::DOG->value,
            'gender' => Gender::MALE->value,
            'lost_at' => now()->subDays(5),
            'status' => PostStatus::ACTIVE->value,
            'location_id' => Location::factory()->create(['lat' => $lat, 'lng' => $lng])->id,
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
        ], $postAttributes));
    }

    private function foundPetAt(float $lat, float $lng, array $postAttributes = []): FoundPet
    {
        $pet = Pet::factory()->create(['species' => Species::DOG->value, 'gender' => Gender::MALE->value]);

        return FoundPet::factory()->create(array_merge([
            'species' => Species::DOG->value,
            'gender' => Gender::MALE->value,
            'found_at' => now()->subDays(3),
            'status' => PostStatus::ACTIVE->value,
            'location_id' => Location::factory()->create(['lat' => $lat, 'lng' => $lng])->id,
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
        ], $postAttributes));
    }

    public function test_a_new_found_post_is_crossed_against_nearby_lost_pets_at_once(): void
    {
        $lostPet = $this->lostPetAt(-34.60, -58.40);
        $farLostPet = $this->lostPetAt(-31.42, -64.18);
        $foundPet = $this->foundPetAt(-34.61, -58.41);

        ScanComparisonsForPostJob::dispatchSync($foundPet);

        $this->assertDatabaseHas('pet_comparisons', ['lost_pet_id' => $lostPet->id, 'found_pet_id' => $foundPet->id]);
        $this->assertDatabaseMissing('pet_comparisons', ['lost_pet_id' => $farLostPet->id]);
    }

    public function test_a_lost_post_is_crossed_against_nearby_found_pets_at_once(): void
    {
        $lostPet = $this->lostPetAt(-34.60, -58.40);
        $foundPet = $this->foundPetAt(-34.61, -58.41);
        $farFoundPet = $this->foundPetAt(-31.42, -64.18);

        ScanComparisonsForPostJob::dispatchSync($lostPet);

        $this->assertDatabaseHas('pet_comparisons', ['lost_pet_id' => $lostPet->id, 'found_pet_id' => $foundPet->id]);
        $this->assertDatabaseMissing('pet_comparisons', ['found_pet_id' => $farFoundPet->id]);
    }

    public function test_a_targeted_scan_rescores_a_pair_compared_minutes_ago(): void
    {
        $lostPet = $this->lostPetAt(-34.60, -58.40);
        $foundPet = $this->foundPetAt(-34.61, -58.41);

        ScanComparisonsForPostJob::dispatchSync($foundPet);
        $this->travel(5)->minutes();
        ScanComparisonsForPostJob::dispatchSync($lostPet);

        $this->assertDatabaseCount('pet_comparisons', 1);
        $this->assertTrue($foundPet->comparisons()->first()->updated_at->gt(now()->subMinute()));
    }

    public function test_a_pet_found_before_the_loss_is_not_crossed(): void
    {
        $this->lostPetAt(-34.60, -58.40, ['lost_at' => now()->subHour()]);
        $foundPet = $this->foundPetAt(-34.61, -58.41, ['found_at' => now()->subDays(2)]);

        ScanComparisonsForPostJob::dispatchSync($foundPet);

        $this->assertDatabaseCount('pet_comparisons', 0);
    }

    public function test_an_inactive_found_post_is_skipped(): void
    {
        $this->lostPetAt(-34.60, -58.40);
        $foundPet = $this->foundPetAt(-34.61, -58.41, ['status' => PostStatus::REUNITED->value]);

        ScanComparisonsForPostJob::dispatchSync($foundPet);

        $this->assertDatabaseCount('pet_comparisons', 0);
    }

    public function test_a_found_post_that_failed_geocoding_is_skipped(): void
    {
        $this->lostPetAt(-34.60, -58.40);
        $foundPet = $this->foundPetAt(-34.61, -58.41);
        $foundPet->location->update(['lat' => null, 'lng' => null]);

        ScanComparisonsForPostJob::dispatchSync($foundPet->fresh());

        $this->assertDatabaseCount('pet_comparisons', 0);
    }

    public function test_an_undetermined_gender_finding_reaches_lost_pets_of_any_gender(): void
    {
        $male = $this->lostPetAt(-34.60, -58.40);
        $female = $this->lostPetAt(-34.60, -58.40, ['gender' => Gender::FEMALE->value]);
        $undetermined = $this->foundPetAt(-34.61, -58.41, ['gender' => Gender::UNDETERMINED->value]);
        $femaleFound = $this->foundPetAt(-34.61, -58.41, ['gender' => Gender::FEMALE->value]);

        ScanComparisonsForPostJob::dispatchSync($undetermined);
        ScanComparisonsForPostJob::dispatchSync($femaleFound);

        $this->assertDatabaseHas('pet_comparisons', ['lost_pet_id' => $male->id, 'found_pet_id' => $undetermined->id]);
        $this->assertDatabaseHas('pet_comparisons', ['lost_pet_id' => $female->id, 'found_pet_id' => $undetermined->id]);
        $this->assertDatabaseHas('pet_comparisons', ['lost_pet_id' => $female->id, 'found_pet_id' => $femaleFound->id]);
        $this->assertDatabaseMissing('pet_comparisons', ['lost_pet_id' => $male->id, 'found_pet_id' => $femaleFound->id]);
    }

    public function test_activating_a_lost_post_queues_a_targeted_scan(): void
    {
        Queue::fake([ScanComparisonsForPostJob::class]);
        $lostPet = LostPet::factory()->create();

        event(new LostPostActivated($lostPet, 'free'));

        Queue::assertPushedOn('comparisons', ScanComparisonsForPostJob::class, fn (ScanComparisonsForPostJob $job): bool => $job->post->is($lostPet));
    }

    public function test_activating_a_found_post_queues_a_targeted_scan(): void
    {
        Queue::fake([ScanComparisonsForPostJob::class]);
        $foundPet = FoundPet::factory()->create();

        event(new FoundPostActivated($foundPet));

        Queue::assertPushedOn('comparisons', ScanComparisonsForPostJob::class, fn (ScanComparisonsForPostJob $job): bool => $job->post->is($foundPet));
    }

    public function test_completing_ai_attributes_rescans_a_found_post(): void
    {
        Queue::fake([ScanComparisonsForPostJob::class]);
        config(['biz.pet_attributes.ai_enabled' => false]);
        $foundPet = FoundPet::factory()->create();

        (new CompletePetAttributesJob($foundPet->petable))->handle(app(CompletePetAttributes::class));

        Queue::assertPushed(ScanComparisonsForPostJob::class, fn (ScanComparisonsForPostJob $job): bool => $job->post->is($foundPet));
    }

    public function test_full_found_and_seen_sweeps_run_only_on_saturday_night(): void
    {
        $sweeps = collect(app(Schedule::class)->events())
            ->filter(fn ($event): bool => str_contains($event->command ?? '', 'app:scan-pet-comparisons')
                || str_contains($event->command ?? '', 'app:scan-pet-sightseeings'))
            ->reject(fn ($event): bool => str_contains($event->command, '900'))
            ->mapWithKeys(fn ($event): array => [
                (str_contains($event->command, 'comparisons') ? 'comparisons' : 'sightseeings') => $event->expression,
            ]);

        $this->assertSame(['comparisons' => '0 23 * * 6', 'sightseeings' => '30 23 * * 6'], $sweeps->sort()->all());
    }
}
