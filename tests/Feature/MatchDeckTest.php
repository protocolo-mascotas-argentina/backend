<?php

namespace Tests\Feature;

use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\PetComparison;
use App\Models\User;
use App\Settings\MatchingSettings;
use App\View\Components\Pet\V2\MatchDeck;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(MatchDeck::class)]
class MatchDeckTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        MatchingSettings::fake(['matchThreshold' => 80]);
    }

    public function test_it_reflects_the_viewers_votes(): void
    {
        $lostPet = $this->lostPet();
        $up = $this->comparisonFor($lostPet);
        $down = $this->comparisonFor($lostPet);
        $untouched = $this->comparisonFor($lostPet);
        $viewer = User::factory()->create();
        $viewer->upVote($up);
        $viewer->downVote($down);
        User::factory()->create()->upVote($untouched);
        PetComparison::query()->update(['votes_balance' => 1]);

        $this->actingAs($viewer);
        $component = new MatchDeck($lostPet->fresh()->petable);

        $this->assertTrue($component->isAuth);
        $this->assertSame([$up->id => 'up', $down->id => 'down', $untouched->id => null], $component->votedInit);
    }

    public function test_guests_see_no_votes(): void
    {
        $lostPet = $this->lostPet();
        $comparison = $this->comparisonFor($lostPet);
        User::factory()->create()->upVote($comparison);

        $component = new MatchDeck($lostPet->fresh()->petable);

        $this->assertFalse($component->isAuth);
        $this->assertSame([$comparison->id => null], $component->votedInit);
    }

    public function test_votes_are_read_in_one_query_whatever_the_number_of_matches(): void
    {
        $lostPet = $this->lostPet();
        foreach (range(1, 5) as $ignored) {
            $this->comparisonFor($lostPet);
        }
        $this->actingAs(User::factory()->create());
        $pet = $lostPet->fresh()->petable;
        $pet->lostPet->similars->loadMissing('counterpartPhotoSimilarities');

        DB::flushQueryLog();
        DB::enableQueryLog();
        new MatchDeck($pet);
        $voteQueries = collect(DB::getQueryLog())->filter(fn (array $query): bool => str_contains($query['query'], '`votes`'));

        $this->assertCount(1, $voteQueries);
    }

    private function lostPet(): LostPet
    {
        return LostPet::factory()->create([
            'petable_id' => Pet::factory()->create()->id,
            'petable_type' => Pet::class,
        ]);
    }

    private function comparisonFor(LostPet $lostPet): PetComparison
    {
        return PetComparison::create([
            'lost_pet_id' => $lostPet->id,
            'found_pet_id' => FoundPet::factory()->create()->id,
            'score' => 850,
            'match' => 85,
            'version' => 6,
            'distance' => 3,
        ]);
    }
}
