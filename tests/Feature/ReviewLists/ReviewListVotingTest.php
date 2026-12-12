<?php

namespace Tests\Feature\ReviewLists;

use App\Http\Controllers\ReviewListVoteController;
use App\Models\LostPet;
use App\Models\MatchCase;
use App\Models\PetComparison;
use App\Models\ReviewList;
use App\Models\ReviewListEntry;
use App\Models\User;
use App\Models\Vote;
use App\Services\ReviewList\ReviewListVotes;
use App\Utils\Enums\PostStatus;
use App\Utils\Votes\VoteItems;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\Feature\ReviewLists\Concerns\BuildsReviewLists;
use Tests\TestCase;

#[CoversClass(ReviewListVoteController::class)]
#[CoversClass(ReviewListVotes::class)]
class ReviewListVotingTest extends TestCase
{
    use BuildsReviewLists;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        Storage::fake('public');
        Permission::findOrCreate('manage posts');
    }

    public function test_guests_are_invited_to_sign_in_and_see_no_votes(): void
    {
        [$reviewList] = $this->sharedList();

        $this->get(route('review-lists.guest', $reviewList))
            ->assertOk()
            ->assertSee('Iniciá sesión para votar')
            ->assertDontSee('creen que es la misma');
    }

    public function test_totals_stay_hidden_until_the_visitor_votes_but_voters_show(): void
    {
        [$reviewList, $entry, $comparison] = $this->sharedList();
        User::factory()->create(['username' => 'vecina'])->upVote($comparison);

        $this->actingAs(User::factory()->create())
            ->get(route('review-lists.guest', $reviewList))
            ->assertOk()
            ->assertSee('1 persona ya votó')
            ->assertSee('Avatar de vecina')
            ->assertSee('Votá para ver lo que opinan los demás')
            ->assertDontSee('1 cree que es la misma, 0 creen que son distintas');
    }

    public function test_voting_shows_the_totals_and_lands_on_the_pair(): void
    {
        [$reviewList, $entry, $comparison] = $this->sharedList();
        $visitor = User::factory()->create();

        $this->actingAs($visitor)
            ->postJson(route('review-lists.vote', [$reviewList, $entry]), ['direction' => 'up'])
            ->assertOk()
            ->assertJsonPath('html', fn (string $html): bool => str_contains($html, '1 cree que es la misma, 0 creen que son distintas') && str_contains($html, 'aria-pressed="true"'));

        $this->assertTrue(Vote::query()->where('user_id', $visitor->id)->where('votable_id', $comparison->id)->where('vote_type', VoteItems::UP)->exists());
    }

    public function test_pressing_the_same_vote_again_takes_it_back_and_the_other_switches_it(): void
    {
        [$reviewList, $entry, $comparison] = $this->sharedList();
        $visitor = User::factory()->create();

        $this->actingAs($visitor)->postJson(route('review-lists.vote', [$reviewList, $entry]), ['direction' => 'up']);
        $this->actingAs($visitor)->postJson(route('review-lists.vote', [$reviewList, $entry]), ['direction' => 'down']);
        $this->assertSame(VoteItems::DOWN, Vote::query()->where('user_id', $visitor->id)->value('vote_type'));

        $this->actingAs($visitor)->postJson(route('review-lists.vote', [$reviewList, $entry]), ['direction' => 'down'])
            ->assertJsonPath('html', fn (string $html): bool => str_contains($html, 'Votá para ver'));
        $this->assertSame(0, Vote::query()->where('user_id', $visitor->id)->count());
    }

    public function test_the_families_answer_as_families_instead_of_voting(): void
    {
        [$reviewList, $entry, $comparison, $lost] = $this->sharedList();

        $this->actingAs($lost->user)
            ->get(route('review-lists.guest', $reviewList))
            ->assertSee('Respondé como familia')
            ->assertDontSee('Creo que son distintas');

        $this->actingAs($lost->user)
            ->postJson(route('review-lists.vote', [$reviewList, $entry]), ['direction' => 'up'])
            ->assertStatus(422);

        $this->actingAs($lost->user)
            ->get(route('review-lists.respond', [$reviewList, $entry]))
            ->assertRedirectContains('/familia/');

        $this->actingAs($lost->user)
            ->followingRedirects()
            ->get(route('review-lists.respond', [$reviewList, $entry]))
            ->assertOk()
            ->assertSee('¿Reconocés a tu mascota?');
    }

    public function test_only_the_owners_reach_the_family_answer(): void
    {
        [$reviewList, $entry] = $this->sharedList();

        $this->actingAs(User::factory()->create())
            ->get(route('review-lists.respond', [$reviewList, $entry]))
            ->assertForbidden();
    }

    public function test_closed_pairs_and_expired_lists_take_no_votes(): void
    {
        [$reviewList, $entry, $comparison, $lost] = $this->sharedList();
        $visitor = User::factory()->create();
        $lost->forceFill(['status' => PostStatus::REUNITED->value])->save();

        $this->actingAs($visitor)
            ->postJson(route('review-lists.vote', [$reviewList, $entry]), ['direction' => 'up'])
            ->assertStatus(422)
            ->assertJsonPath('html', fn (string $html): bool => str_contains($html, '0 creen que es la misma, 0 creen que son distintas') && ! str_contains($html, 'data-vote>'));

        $this->assertSame(0, Vote::query()->count());
    }

    public function test_two_community_votes_open_the_case_from_a_list(): void
    {
        [$reviewList, $entry, $comparison] = $this->sharedList();

        foreach (User::factory()->count(2)->create() as $visitor) {
            $this->actingAs($visitor)->postJson(route('review-lists.vote', [$reviewList, $entry]), ['direction' => 'up'])->assertOk();
        }

        $this->assertSame($comparison->id, MatchCase::query()->value('pet_comparison_id'));
    }

    public function test_the_team_sees_totals_and_voters_and_can_vote_in_place(): void
    {
        [$reviewList, $entry, $comparison] = $this->sharedList();
        User::factory()->create(['username' => 'vecino'])->downVote($comparison);
        $curator = $this->curator();

        $this->actingAs($curator)
            ->get(route('admin.review-lists.show', $reviewList))
            ->assertSee('0 creen que es la misma, 1 cree que son distintas')
            ->assertSee('Avatar de vecino');

        $this->actingAs($curator)
            ->postJson(route('review-lists.vote', [$reviewList, $entry]), ['direction' => 'up', 'always_show_counts' => 1])
            ->assertJsonPath('html', fn (string $html): bool => str_contains($html, '1 cree que es la misma, 1 cree que son distintas') && str_contains($html, 'always_show_counts'));
    }

    public function test_a_pair_of_another_list_is_refused(): void
    {
        [$reviewList] = $this->sharedList();
        [, $foreignEntry] = $this->sharedList();

        $this->actingAs(User::factory()->create())
            ->postJson(route('review-lists.vote', [$reviewList, $foreignEntry]), ['direction' => 'up'])
            ->assertNotFound();
    }

    /**
     * @return array{0: ReviewList, 1: ReviewListEntry, 2: PetComparison, 3: LostPet}
     */
    private function sharedList(): array
    {
        $lost = $this->lostPost();
        $comparison = $this->comparison($lost);
        $reviewList = $this->reviewList([$comparison]);
        $reviewList->forceFill(['guest_view_enabled' => true])->save();

        return [$reviewList, $reviewList->entries()->firstOrFail(), $comparison, $lost];
    }
}
