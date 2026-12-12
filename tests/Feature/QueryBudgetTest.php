<?php

namespace Tests\Feature;

use App\Http\Controllers\Dashboard\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PetController;
use App\Http\Controllers\PetMatchController;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\PetComparison;
use App\Models\PetSightseeing;
use App\Models\SeenPet;
use App\Models\User;
use App\Settings\MatchingSettings;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Query budgets for the busiest pages. Each runs on a dataset with several
 * rows in every list, so a query added per row (a missed eager load) blows
 * the budget even though the page still renders fine.
 *
 * When a budget fails, the message lists the most repeated SQL. Raise a budget
 * only for a fixed extra query, never for one that grows with the rows.
 */
#[CoversClass(HomeController::class)]
#[CoversClass(PetController::class)]
#[CoversClass(DashboardController::class)]
#[CoversClass(PetMatchController::class)]
class QueryBudgetTest extends TestCase
{
    use RefreshDatabase;

    private const ROWS = 6;

    protected function setUp(): void
    {
        parent::setUp();

        MatchingSettings::fake(['matchThreshold' => 80, 'urgentSightingHours' => 72]);
    }

    /**
     * @return array<string, array{bool}>
     */
    public static function viewers(): array
    {
        return [
            'guest' => [false],
            'signed in' => [true],
        ];
    }

    #[DataProvider('viewers')]
    public function test_the_home_wall(bool $signedIn): void
    {
        LostPet::factory()->count(self::ROWS)->create(['status' => PostStatus::ACTIVE->value]);
        FoundPet::factory()->count(self::ROWS)->create(['status' => PostStatus::ACTIVE->value]);
        SeenPet::factory()->count(self::ROWS)->create(['status' => PostStatus::ACTIVE->value]);
        $this->signIn($signedIn);

        $this->assertQueryCountAtMost($signedIn ? 35 : 25, fn () => $this->get(route('home'))->assertOk());
    }

    #[DataProvider('viewers')]
    public function test_the_lost_pet_page(bool $signedIn): void
    {
        $lostPet = $this->busyLostPet();
        $this->signIn($signedIn);

        $this->assertQueryCountAtMost($signedIn ? 80 : 53, fn () => $this->get(route('pet.profile', $lostPet->petable))->assertOk()->assertSee('Avistajes posibles')->assertSee('Comentario 1'));
    }

    public function test_the_lost_pet_page_for_its_owner(): void
    {
        $lostPet = $this->busyLostPet();
        $this->actingAs($lostPet->user);

        $this->assertQueryCountAtMost(81, fn () => $this->get(route('pet.profile', $lostPet->petable))->assertOk()->assertSee('Avistajes posibles')->assertSee('Comentario 1'));
    }

    public function test_the_family_dashboard(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        foreach (range(1, 3) as $ignored) {
            $this->busyLostPet(['user_id' => $owner->id]);
        }
        $this->actingAs($owner);

        $this->assertQueryCountAtMost(63, fn () => $this->get(route('dashboard'))->assertOk());
    }

    #[DataProvider('viewers')]
    public function test_the_comparison_page(bool $signedIn): void
    {
        $comparison = PetComparison::query()
            ->where('lost_pet_id', $this->busyLostPet()->id)
            ->firstOrFail();
        $this->signIn($signedIn);

        $this->assertQueryCountAtMost($signedIn ? 29 : 15, fn () => $this->get(route('pet.matches.show', $comparison))->assertOk());
    }

    private function signIn(bool $signedIn): void
    {
        if ($signedIn) {
            $this->actingAs(User::factory()->create(['email_verified_at' => now()]));
        }
    }

    /**
     * A lost post with several matches, sightings, comments and votes: every
     * list the page renders has more than one row.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function busyLostPet(array $attributes = []): LostPet
    {
        $lostPet = LostPet::factory()->create(array_merge([
            'status' => PostStatus::ACTIVE->value,
            'lost_at' => now()->subDays(5),
            'expires_at' => now()->addDays(30),
        ], $attributes));
        $voters = User::factory()->count(2)->create();

        foreach (range(1, self::ROWS) as $index) {
            $comparison = PetComparison::create([
                'lost_pet_id' => $lostPet->id,
                'found_pet_id' => FoundPet::factory()->create(['status' => PostStatus::ACTIVE->value])->id,
                'score' => 850,
                'match' => 85,
                'version' => 6,
                'distance' => $index,
            ]);
            $sighting = PetSightseeing::create([
                'lost_pet_id' => $lostPet->id,
                'seen_pet_id' => SeenPet::factory()->create(['status' => PostStatus::ACTIVE->value, 'seen_at' => now()->subHours($index)])->id,
                'score' => 850,
                'match' => 85,
                'version' => 6,
                'distance' => $index,
            ]);
            $voters->each(function (User $voter) use ($comparison, $sighting): void {
                $voter->upVote($comparison);
                $voter->upVote($sighting);
            });
            $lostPet->petable->commentAsUser(User::factory()->create(), "Comentario {$index}");
        }

        return $lostPet->fresh();
    }
}
