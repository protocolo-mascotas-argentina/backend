<?php

namespace Tests\Feature;

use App\Console\Kernel;
use App\Jobs\ScanGrowingRadiiJob;
use App\Models\FoundPet;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\PetComparison;
use App\Models\SeenPet;
use App\Services\Comparison\FoundPetScanner;
use App\Services\Comparison\SightingScanner;
use App\Settings\MatchingSettings;
use App\Utils\Enums\Gender;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Species;
use Carbon\Carbon;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(ScanGrowingRadiiJob::class)]
#[CoversClass(FoundPetScanner::class)]
#[CoversClass(SightingScanner::class)]
#[CoversClass(Kernel::class)]
class ScanGrowingRadiiJobTest extends TestCase
{
    use RefreshDatabase;

    /**
     * About 150 km south of the lost pet: outside the 60 km first-day radius,
     * inside the ~220 km radius of a pet lost 40 days ago.
     */
    private const NEWLY_REACHED_LAT = -35.95;

    protected function setUp(): void
    {
        parent::setUp();

        MatchingSettings::fake(['matchThreshold' => 80]);
        config(['biz.photo_similarity.enabled' => false]);
    }

    private function petAttributes(): array
    {
        return [
            'species' => Species::DOG->value,
            'gender' => Gender::MALE->value,
            'status' => PostStatus::ACTIVE->value,
            'petable_id' => Pet::factory()->create(['species' => Species::DOG->value, 'gender' => Gender::MALE->value])->id,
            'petable_type' => Pet::class,
        ];
    }

    private function lostPetLostDaysAgo(int $days): LostPet
    {
        return LostPet::factory()->create($this->petAttributes() + [
            'lost_at' => now()->subDays($days),
            'location_id' => Location::factory()->create(['lat' => -34.60, 'lng' => -58.40])->id,
        ]);
    }

    private function foundPetAt(float $lat): FoundPet
    {
        return FoundPet::factory()->create($this->petAttributes() + [
            'found_at' => now()->subDay(),
            'location_id' => Location::factory()->create(['lat' => $lat, 'lng' => -58.40])->id,
        ]);
    }

    private function seenPetAt(float $lat): SeenPet
    {
        return SeenPet::factory()->create($this->petAttributes() + [
            'seen_at' => now()->subDay(),
            'location_id' => Location::factory()->create(['lat' => $lat, 'lng' => -58.40])->id,
        ]);
    }

    private function runJob(): void
    {
        app()->call([new ScanGrowingRadiiJob, 'handle']);
    }

    public function test_it_scores_found_and_seen_posts_the_widened_radius_now_reaches(): void
    {
        $lostPet = $this->lostPetLostDaysAgo(40);
        $foundPet = $this->foundPetAt(self::NEWLY_REACHED_LAT);
        $seenPet = $this->seenPetAt(self::NEWLY_REACHED_LAT);

        $this->runJob();

        $this->assertDatabaseHas('pet_comparisons', ['lost_pet_id' => $lostPet->id, 'found_pet_id' => $foundPet->id]);
        $this->assertDatabaseHas('pet_sightseeings', ['lost_pet_id' => $lostPet->id, 'seen_pet_id' => $seenPet->id]);
    }

    public function test_posts_beyond_the_current_radius_are_left_alone(): void
    {
        $this->lostPetLostDaysAgo(40);
        $this->foundPetAt(-38.20);
        $this->seenPetAt(-38.20);

        $this->runJob();

        $this->assertDatabaseCount('pet_comparisons', 0);
        $this->assertDatabaseCount('pet_sightseeings', 0);
    }

    public function test_a_pet_lost_yesterday_does_not_reach_that_far_yet(): void
    {
        $this->lostPetLostDaysAgo(1);
        $this->foundPetAt(self::NEWLY_REACHED_LAT);

        $this->runJob();

        $this->assertDatabaseCount('pet_comparisons', 0);
    }

    public function test_pairs_already_compared_are_not_rescored(): void
    {
        $lostPet = $this->lostPetLostDaysAgo(40);
        $foundPet = $this->foundPetAt(self::NEWLY_REACHED_LAT);
        $comparison = PetComparison::create([
            'lost_pet_id' => $lostPet->id,
            'found_pet_id' => $foundPet->id,
            'score' => 100,
            'match' => 22,
            'version' => 1,
            'distance' => 150,
        ]);
        PetComparison::query()->update(['updated_at' => Carbon::now()->subDays(3)]);

        $this->runJob();

        $this->assertDatabaseCount('pet_comparisons', 1);
        $this->assertTrue($comparison->fresh()->updated_at->lt(now()->subDays(2)));
    }

    public function test_lost_pets_whose_radius_already_hit_the_cap_are_skipped(): void
    {
        $this->lostPetLostDaysAgo(380);
        $this->foundPetAt(self::NEWLY_REACHED_LAT);

        $this->runJob();

        $this->assertDatabaseCount('pet_comparisons', 0);
    }

    public function test_inactive_lost_pets_are_skipped(): void
    {
        $this->lostPetLostDaysAgo(40)->update(['status' => PostStatus::REUNITED->value]);
        $this->foundPetAt(self::NEWLY_REACHED_LAT);

        $this->runJob();

        $this->assertDatabaseCount('pet_comparisons', 0);
    }

    public function test_it_runs_daily(): void
    {
        $events = collect(app(Schedule::class)->events())
            ->filter(fn ($event): bool => str_contains($event->command ?? '', 'app:scan-growing-radii'));

        $this->assertCount(1, $events);
        $this->assertSame('15 2 * * *', $events->first()->expression);
    }
}
