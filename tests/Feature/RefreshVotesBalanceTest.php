<?php

namespace Tests\Feature;

use App\Listeners\RefreshVotesBalance;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\PetComparison;
use App\Models\PetSightseeing;
use App\Models\SeenPet;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(RefreshVotesBalance::class)]
class RefreshVotesBalanceTest extends TestCase
{
    use RefreshDatabase;

    private function comparison(int $balance = 0): PetComparison
    {
        return PetComparison::create([
            'lost_pet_id' => LostPet::factory()->create()->id,
            'found_pet_id' => FoundPet::factory()->create()->id,
            'score' => 80,
            'match' => 22,
            'version' => 6,
            'distance' => 5,
            'votes_balance' => $balance,
        ]);
    }

    private function sightseeing(): PetSightseeing
    {
        return PetSightseeing::create([
            'lost_pet_id' => LostPet::factory()->create()->id,
            'seen_pet_id' => SeenPet::factory()->create()->id,
            'score' => 75,
            'match' => 20,
            'version' => 6,
            'distance' => 10,
            'votes_balance' => 0,
        ]);
    }

    public function test_an_up_vote_raises_the_comparison_balance_at_once(): void
    {
        $comparison = $this->comparison();

        User::factory()->create()->upVote($comparison);
        User::factory()->create()->upVote($comparison);

        $this->assertSame(2, $comparison->fresh()->votes_balance);
    }

    public function test_a_down_vote_lowers_the_sightseeing_balance_at_once(): void
    {
        $sightseeing = $this->sightseeing();

        User::factory()->create()->downVote($sightseeing);

        $this->assertSame(-1, $sightseeing->fresh()->votes_balance);
    }

    public function test_changing_a_vote_swings_the_balance(): void
    {
        $comparison = $this->comparison();
        $user = User::factory()->create();

        $user->upVote($comparison);
        $user->downVote($comparison);

        $this->assertSame(-1, $comparison->fresh()->votes_balance);
    }

    public function test_withdrawing_a_vote_takes_it_back_out(): void
    {
        $comparison = $this->comparison();
        $user = User::factory()->create();
        User::factory()->create()->upVote($comparison);

        $user->upVote($comparison);
        $user->cancelVote($comparison);

        $this->assertSame(1, $comparison->fresh()->votes_balance);
    }

    public function test_a_stale_balance_is_replaced_by_the_true_count_not_nudged(): void
    {
        $comparison = $this->comparison(balance: 9);

        User::factory()->create()->upVote($comparison);

        $this->assertSame(1, $comparison->fresh()->votes_balance);
    }

    public function test_a_vote_on_a_deleted_comparison_is_ignored(): void
    {
        $comparison = $this->comparison();
        $user = User::factory()->create();
        $user->upVote($comparison);
        $comparison->delete();

        $user->cancelVote($comparison);

        $this->assertNull(PetComparison::find($comparison->id));
    }
}
