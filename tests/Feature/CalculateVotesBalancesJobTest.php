<?php

namespace Tests\Feature;

use App\Jobs\CalculateVotesBalancesJob;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\PetComparison;
use App\Models\PetSightseeing;
use App\Models\SeenPet;
use App\Models\User;
use App\Models\Vote;
use App\Utils\Votes\VoteItems;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Mockery;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(CalculateVotesBalancesJob::class)]
class CalculateVotesBalancesJobTest extends TestCase
{
    use RefreshDatabase;

    private function createComparisonWithVotes(int $upVotes = 0, int $downVotes = 0, int $currentBalance = 0): PetComparison
    {
        $lostPet = LostPet::factory()->create();
        $foundPet = FoundPet::factory()->create();

        $comparison = PetComparison::create([
            'lost_pet_id' => $lostPet->id,
            'found_pet_id' => $foundPet->id,
            'score' => 80,
            'match' => 22,
            'version' => 6,
            'distance' => 5,
            'votes_balance' => $currentBalance,
        ]);

        $this->createVotes($comparison, $upVotes, $downVotes);

        // Casting a vote refreshes the balance; put the stale value back.
        $comparison->forceFill(['votes_balance' => $currentBalance])->saveQuietly();

        return $comparison;
    }

    private function createSightseeingWithVotes(int $upVotes = 0, int $downVotes = 0, int $currentBalance = 0): PetSightseeing
    {
        $lostPet = LostPet::factory()->create();
        $seenPet = SeenPet::factory()->create();

        $sightseeing = PetSightseeing::create([
            'lost_pet_id' => $lostPet->id,
            'seen_pet_id' => $seenPet->id,
            'score' => 75,
            'match' => 20,
            'version' => 6,
            'distance' => 10,
            'votes_balance' => $currentBalance,
        ]);

        $this->createVotes($sightseeing, $upVotes, $downVotes);

        // Casting a vote refreshes the balance; put the stale value back.
        $sightseeing->forceFill(['votes_balance' => $currentBalance])->saveQuietly();

        return $sightseeing;
    }

    private function createVotes($votable, int $upVotes, int $downVotes): void
    {
        for ($i = 0; $i < $upVotes; $i++) {
            $user = User::factory()->create();
            Vote::create([
                'user_id' => $user->id,
                'votable_id' => $votable->id,
                'votable_type' => $votable->getMorphClass(),
                'vote_type' => VoteItems::UP,
            ]);
        }

        for ($i = 0; $i < $downVotes; $i++) {
            $user = User::factory()->create();
            Vote::create([
                'user_id' => $user->id,
                'votable_id' => $votable->id,
                'votable_type' => $votable->getMorphClass(),
                'vote_type' => VoteItems::DOWN,
            ]);
        }
    }

    public function test_updates_comparison_balance_when_stale(): void
    {
        $comparison = $this->createComparisonWithVotes(upVotes: 5, downVotes: 2, currentBalance: 0);

        (new CalculateVotesBalancesJob)->handle();

        $this->assertSame(3, $comparison->fresh()->votes_balance);
    }

    public function test_skips_comparison_when_balance_already_correct(): void
    {
        $comparison = $this->createComparisonWithVotes(upVotes: 3, downVotes: 1, currentBalance: 2);

        (new CalculateVotesBalancesJob)->handle();

        $this->assertSame(2, $comparison->fresh()->votes_balance);
    }

    public function test_updates_sightseeing_balance_when_stale(): void
    {
        $sightseeing = $this->createSightseeingWithVotes(upVotes: 4, downVotes: 1, currentBalance: 0);

        (new CalculateVotesBalancesJob)->handle();

        $this->assertSame(3, $sightseeing->fresh()->votes_balance);
    }

    public function test_skips_sightseeing_when_balance_already_correct(): void
    {
        $sightseeing = $this->createSightseeingWithVotes(upVotes: 2, downVotes: 2, currentBalance: 0);

        (new CalculateVotesBalancesJob)->handle();

        $this->assertSame(0, $sightseeing->fresh()->votes_balance);
    }

    public function test_handles_negative_balance(): void
    {
        $comparison = $this->createComparisonWithVotes(upVotes: 1, downVotes: 4, currentBalance: 0);

        (new CalculateVotesBalancesJob)->handle();

        $this->assertSame(-3, $comparison->fresh()->votes_balance);
    }

    public function test_handles_no_votes(): void
    {
        $comparison = $this->createComparisonWithVotes(upVotes: 0, downVotes: 0, currentBalance: 0);

        (new CalculateVotesBalancesJob)->handle();

        $this->assertSame(0, $comparison->fresh()->votes_balance);
    }

    public function test_updates_multiple_records(): void
    {
        $comp1 = $this->createComparisonWithVotes(upVotes: 3, downVotes: 0, currentBalance: 0);
        $comp2 = $this->createComparisonWithVotes(upVotes: 0, downVotes: 2, currentBalance: 0);
        $sight1 = $this->createSightseeingWithVotes(upVotes: 5, downVotes: 1, currentBalance: 0);

        (new CalculateVotesBalancesJob)->handle();

        $this->assertSame(3, $comp1->fresh()->votes_balance);
        $this->assertSame(-2, $comp2->fresh()->votes_balance);
        $this->assertSame(4, $sight1->fresh()->votes_balance);
    }

    public function test_reports_one_summary_line_however_many_rows_it_corrects(): void
    {
        $this->seedStaleComparisons(50);

        Log::spy();

        (new CalculateVotesBalancesJob)->handle();

        Log::shouldHaveReceived('info')
            ->once()
            ->with('CalculateVotesBalancesJob finished', Mockery::on(
                fn (array $context): bool => $context['comparisons_updated'] === 50
                    && $context['sightseeings_updated'] === 0
            ));
    }

    public function test_updates_every_row_when_the_batch_spans_multiple_chunks(): void
    {
        $this->seedStaleComparisons(1200);

        (new CalculateVotesBalancesJob)->handle();

        $this->assertSame(
            0,
            PetComparison::where('votes_balance', '!=', 0)->count(),
            'rows past the first chunk kept their stale balance'
        );
    }

    public function test_the_full_recount_runs_nightly(): void
    {
        $event = collect($this->app->make(Schedule::class)->events())
            ->first(fn (Event $event) => str_contains((string) $event->command, 'app:calculate-votes-balances'));

        $this->assertNotNull($event);
        $this->assertSame('5 4 * * *', $event->expression);
    }

    /**
     * Comparisons carrying a balance no vote justifies, so every one of them
     * is stale and needs correcting.
     */
    private function seedStaleComparisons(int $count): void
    {
        $lostPet = LostPet::factory()->create();
        $foundPet = FoundPet::factory()->create();

        $rows = [];

        for ($i = 0; $i < $count; $i++) {
            $rows[] = [
                'lost_pet_id' => $lostPet->id,
                'found_pet_id' => $foundPet->id,
                'score' => 80,
                'match' => 22,
                'version' => 6,
                'distance' => 5,
                'votes_balance' => 7,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        foreach (array_chunk($rows, 300) as $chunk) {
            PetComparison::insert($chunk);
        }
    }
}
