<?php

namespace Tests\Feature\ContactUnlock;

use App\Enums\ContactUnlockVerdict;
use App\Enums\ReputationLevel;
use App\Mail\ContactUnlockNotice;
use App\Models\Contact;
use App\Models\ContactUnlock;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\MatchCase;
use App\Models\PetComparison;
use App\Models\PetPostMember;
use App\Models\PetSightseeing;
use App\Models\SeenPet;
use App\Models\User;
use App\Models\UserBlock;
use App\Notifications\ContactUnlockCapReachedTelegram;
use App\Services\ContactUnlock\ContactUnlocker;
use App\Services\ContactUnlock\ContactUnlockGate;
use App\Services\MatchCase\MatchCaseGate;
use App\Settings\MatchingSettings;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(ContactUnlockGate::class)]
#[CoversClass(ContactUnlocker::class)]
class ContactUnlockTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        Permission::findOrCreate('manage posts');
        Permission::findOrCreate('view pet');

        app(MatchingSettings::class)->fill(['matchThreshold' => 80])->save();
    }

    public function test_a_lost_family_sees_a_team_only_found_post_once_the_community_backs_the_match(): void
    {
        $comparison = $this->comparison();
        $this->voteUp($comparison, 1);

        $this->actingAs($comparison->lostPet->user)
            ->postJson(route('api.pet.contact.details', $comparison->foundPet->petable))
            ->assertOk()
            ->assertJson([
                'success' => true,
                'by_match' => true,
                'mobile' => '1155550000',
                'email' => 'encontrado@test.com',
            ]);

        $this->assertDatabaseHas('contact_unlocks', [
            'user_id' => $comparison->lostPet->user_id,
            'target_post_type' => $comparison->foundPet->getMorphClass(),
            'target_post_id' => $comparison->foundPet->id,
            'pair_id' => $comparison->id,
        ]);
    }

    public function test_the_found_family_sees_the_lost_post_the_same_way(): void
    {
        $comparison = $this->comparison();
        $this->voteUp($comparison, 1);

        $this->actingAs($comparison->foundPet->user)
            ->postJson(route('api.pet.contact.details', $comparison->lostPet->petable))
            ->assertOk()
            ->assertJson(['success' => true, 'email' => 'perdido@test.com']);
    }

    public function test_a_match_without_community_votes_stays_closed(): void
    {
        $comparison = $this->comparison();

        $this->actingAs($comparison->lostPet->user)
            ->postJson(route('api.pet.contact.details', $comparison->foundPet->petable))
            ->assertForbidden();

        $this->assertSame(
            ContactUnlockVerdict::AwaitingVotes,
            $this->verdictFor($comparison->lostPet->user, $comparison),
        );
        $this->assertDatabaseCount('contact_unlocks', 0);
    }

    public function test_votes_from_either_family_including_co_managers_do_not_count(): void
    {
        $comparison = $this->comparison();
        $coManager = User::factory()->create();
        PetPostMember::factory()->create([
            'post_type' => $comparison->foundPet->getMorphClass(),
            'post_id' => $comparison->foundPet->id,
            'user_id' => $coManager->id,
        ]);

        $comparison->lostPet->user->upVote($comparison);
        $comparison->foundPet->user->upVote($comparison);
        $coManager->upVote($comparison);

        $this->assertSame(0, app(MatchCaseGate::class)->communityBalance($comparison->fresh()));
        $this->assertSame(
            ContactUnlockVerdict::AwaitingVotes,
            $this->verdictFor($comparison->lostPet->user, $comparison),
        );
    }

    public function test_a_downvote_takes_the_details_back(): void
    {
        $comparison = $this->comparison();
        $this->voteUp($comparison, 1);
        User::factory()->create()->downVote($comparison);

        $this->actingAs($comparison->lostPet->user)
            ->postJson(route('api.pet.contact.details', $comparison->foundPet->petable))
            ->assertForbidden();
    }

    public function test_a_weak_match_never_unlocks(): void
    {
        $comparison = $this->comparison(['match' => 60]);
        $this->voteUp($comparison, 3);

        $this->assertNull(app(ContactUnlockGate::class)->pairFor($comparison->lostPet->user, $comparison->foundPet));
    }

    public function test_a_dismissed_match_never_unlocks(): void
    {
        $comparison = $this->comparison(['owner_dismissed_at' => now()]);
        $this->voteUp($comparison, 3);

        $this->assertNull(app(ContactUnlockGate::class)->pairFor($comparison->lostPet->user, $comparison->foundPet));
    }

    public function test_a_closed_post_withholds_the_details(): void
    {
        $comparison = $this->comparison();
        $this->voteUp($comparison, 1);
        $comparison->lostPet->update(['status' => PostStatus::REUNITED->value]);

        $this->actingAs($comparison->lostPet->user)
            ->postJson(route('api.pet.contact.details', $comparison->foundPet->petable))
            ->assertForbidden();
    }

    public function test_a_block_either_way_withholds_the_details(): void
    {
        $comparison = $this->comparison();
        $this->voteUp($comparison, 1);
        UserBlock::create(['blocker_id' => $comparison->foundPet->user_id, 'blocked_id' => $comparison->lostPet->user_id]);

        $this->assertSame(
            ContactUnlockVerdict::Withheld,
            $this->verdictFor($comparison->lostPet->user, $comparison),
        );
    }

    public function test_a_restricted_account_gets_no_details(): void
    {
        $comparison = $this->comparison();
        $this->voteUp($comparison, 1);
        $comparison->lostPet->user->forceFill(['reputation_level' => ReputationLevel::Restricted])->save();

        $this->assertSame(
            ContactUnlockVerdict::Withheld,
            $this->verdictFor($comparison->lostPet->user->fresh(), $comparison),
        );
    }

    public function test_the_team_can_hold_a_posts_details(): void
    {
        $comparison = $this->comparison();
        $this->voteUp($comparison, 1);

        $moderator = User::factory()->create();
        $moderator->givePermissionTo('manage posts');

        $this->actingAs($moderator)
            ->post(route('admin.pets.contact-via-team', $comparison->foundPet->petable))
            ->assertRedirect();

        $this->assertNotNull($comparison->foundPet->fresh()->contact_via_team_at);

        $this->actingAs($comparison->lostPet->user)
            ->postJson(route('api.pet.contact.details', $comparison->foundPet->petable))
            ->assertForbidden();

        $this->actingAs($moderator)->post(route('admin.pets.contact-via-team', $comparison->foundPet->petable));

        $this->assertNull($comparison->foundPet->fresh()->contact_via_team_at);
    }

    public function test_only_staff_can_hold_a_posts_details(): void
    {
        $comparison = $this->comparison();

        $this->actingAs($comparison->lostPet->user)
            ->post(route('admin.pets.contact-via-team', $comparison->foundPet->petable))
            ->assertForbidden();
    }

    public function test_hiding_a_cases_contacts_also_withholds_the_unlock(): void
    {
        $comparison = $this->comparison();
        $this->voteUp($comparison, 1);
        MatchCase::factory()->create([
            'pet_comparison_id' => $comparison->id,
            'lost_pet_id' => $comparison->lost_pet_id,
            'found_pet_id' => $comparison->found_pet_id,
            'contacts_hidden_at' => now(),
        ]);

        $this->assertSame(
            ContactUnlockVerdict::Withheld,
            $this->verdictFor($comparison->lostPet->user, $comparison->fresh()),
        );
    }

    public function test_a_co_manager_unlocks_for_the_family(): void
    {
        $comparison = $this->comparison();
        $this->voteUp($comparison, 1);
        $coManager = User::factory()->create();
        PetPostMember::factory()->create([
            'post_type' => $comparison->lostPet->getMorphClass(),
            'post_id' => $comparison->lostPet->id,
            'user_id' => $coManager->id,
        ]);

        $this->actingAs($coManager)
            ->postJson(route('api.pet.contact.details', $comparison->foundPet->petable))
            ->assertOk()
            ->assertJson(['success' => true]);
    }

    public function test_a_stranger_without_a_matching_post_gets_nothing(): void
    {
        $comparison = $this->comparison();
        $this->voteUp($comparison, 1);

        $this->actingAs(User::factory()->create())
            ->postJson(route('api.pet.contact.details', $comparison->foundPet->petable))
            ->assertForbidden();
    }

    public function test_the_other_family_hears_once_per_pair(): void
    {
        $comparison = $this->comparison();
        $this->voteUp($comparison, 1);
        $viewer = $comparison->lostPet->user;

        foreach (range(1, 2) as $ignored) {
            $this->actingAs($viewer)
                ->postJson(route('api.pet.contact.details', $comparison->foundPet->petable))
                ->assertOk();
        }

        $this->assertDatabaseCount('contact_unlocks', 1);
        $this->assertSame(1, $comparison->foundPet->user->notifications()->count());
        $this->assertSame('match_detected', $comparison->foundPet->user->notifications()->first()->data['type']);
    }

    public function test_the_daily_cap_sends_the_family_to_the_inbox_and_tells_the_team_once(): void
    {
        Notification::fake();
        config(['biz.contact_unlock.daily_cap' => 1]);

        $first = $this->comparison();
        $viewer = $first->lostPet->user;
        $second = $this->comparison([], $first->lostPet);
        $this->voteUp($first, 1);
        $this->voteUp($second, 1);

        $this->actingAs($viewer)
            ->postJson(route('api.pet.contact.details', $first->foundPet->petable))
            ->assertOk();

        foreach (range(1, 2) as $ignored) {
            $this->actingAs($viewer)
                ->postJson(route('api.pet.contact.details', $second->foundPet->petable))
                ->assertForbidden();
        }

        Notification::assertSentOnDemandTimes(ContactUnlockCapReachedTelegram::class, 1);

        $this->actingAs($viewer)
            ->postJson(route('api.pet.contact.details', $first->foundPet->petable))
            ->assertOk();
    }

    public function test_the_per_post_cap_counts_unlocks_from_one_post(): void
    {
        config(['biz.contact_unlock.per_post_cap' => 1]);

        $first = $this->comparison();
        $second = $this->comparison([], $first->lostPet);
        $this->voteUp($first, 1);
        $this->voteUp($second, 1);
        $viewer = $first->lostPet->user;

        $this->actingAs($viewer)->postJson(route('api.pet.contact.details', $first->foundPet->petable))->assertOk();

        $this->assertSame(ContactUnlockVerdict::CapReached, $this->verdictFor($viewer, $second));
    }

    public function test_a_lost_family_sees_who_reported_a_matching_sighting(): void
    {
        $sighting = $this->sighting();
        $this->voteUp($sighting, 1);

        $this->actingAs($sighting->lostPet->user)
            ->postJson(route('api.pet.contact.details', $sighting->seenPet->petable))
            ->assertOk()
            ->assertJson(['success' => true, 'email' => 'avistaje@test.com']);

        $this->assertSame(1, $sighting->seenPet->user->notifications()->count());
    }

    public function test_whoever_reported_a_sighting_never_gets_the_lost_familys_details(): void
    {
        $sighting = $this->sighting();
        $this->voteUp($sighting, 3);

        $this->assertNull(app(ContactUnlockGate::class)->pairOf($sighting->seenPet->user, $sighting));

        $this->actingAs($sighting->seenPet->user)
            ->postJson(route('api.pet.contact.details', $sighting->lostPet->petable))
            ->assertForbidden();
    }

    public function test_the_reason_is_no_longer_required_for_a_community_post(): void
    {
        $comparison = $this->comparison(foundPrivacy: 2);

        $this->actingAs(User::factory()->create())
            ->postJson(route('api.pet.contact.details', $comparison->foundPet->petable))
            ->assertOk()
            ->assertJson(['success' => true, 'by_match' => false]);

        $this->assertDatabaseCount('contact_unlocks', 0);
    }

    public function test_the_post_page_offers_the_unlock_to_the_matching_family(): void
    {
        $comparison = $this->comparison();
        $this->voteUp($comparison, 1);

        $this->actingAs($comparison->lostPet->user)
            ->get(route('pet.profile', $comparison->foundPet->petable))
            ->assertOk()
            ->assertSee('data-contact-unlock="unlockable"', false)
            ->assertSee('Tenés una coincidencia con este aviso');
    }

    public function test_the_post_page_explains_what_is_missing_before_the_votes(): void
    {
        $comparison = $this->comparison();

        $this->actingAs($comparison->lostPet->user)
            ->get(route('pet.profile', $comparison->foundPet->petable))
            ->assertOk()
            ->assertSee('data-contact-unlock="awaiting_votes"', false);
    }

    public function test_strangers_see_no_unlock_on_the_post_page(): void
    {
        $comparison = $this->comparison();
        $this->voteUp($comparison, 1);

        $this->actingAs(User::factory()->create())
            ->get(route('pet.profile', $comparison->foundPet->petable))
            ->assertOk()
            ->assertDontSee('data-contact-unlock', false);
    }

    public function test_the_comparison_page_offers_the_unlock_to_either_family(): void
    {
        $comparison = $this->comparison();
        $this->voteUp($comparison, 1);

        $this->actingAs($comparison->foundPet->user)
            ->get(route('pet.matches.show', $comparison))
            ->assertOk()
            ->assertSee('data-contact-unlock="unlockable"', false);
    }

    public function test_the_matches_list_puts_unvoted_pairs_first_for_volunteers(): void
    {
        $comparison = $this->comparison();

        $this->actingAs(User::factory()->create())
            ->get(route('pet.matches.index'))
            ->assertOk()
            ->assertSee('data-awaiting-votes', false);

        $this->voteUp($comparison, 1);

        $this->actingAs(User::factory()->create())
            ->get(route('pet.matches.index'))
            ->assertOk()
            ->assertDontSee('data-awaiting-votes', false);
    }

    public function test_holders_of_team_only_posts_hear_about_it_once(): void
    {
        $comparison = $this->comparison();
        $holder = $comparison->foundPet->user;

        $this->artisan('app:announce-contact-unlock')->assertSuccessful();
        $this->artisan('app:announce-contact-unlock')->assertSuccessful();

        $this->assertSame(1, $holder->notifications()->count());
        Mail::assertQueued(ContactUnlockNotice::class, 2);
    }

    public function test_the_admin_case_view_shows_who_already_looked(): void
    {
        $comparison = $this->comparison();
        $this->voteUp($comparison, 1);
        $matchCase = MatchCase::factory()->create([
            'pet_comparison_id' => $comparison->id,
            'lost_pet_id' => $comparison->lost_pet_id,
            'found_pet_id' => $comparison->found_pet_id,
        ]);
        ContactUnlock::factory()->create([
            'user_id' => $comparison->lostPet->user_id,
            'pair_type' => $comparison->getMorphClass(),
            'pair_id' => $comparison->id,
        ]);

        $moderator = User::factory()->create();
        $moderator->givePermissionTo('manage posts');

        $this->actingAs($moderator)
            ->get(route('admin.match-cases.show', $matchCase))
            ->assertOk()
            ->assertSee('data-contact-unlocks', false);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function comparison(array $attributes = [], ?LostPet $lostPet = null, int $foundPrivacy = 3): PetComparison
    {
        $lostPet ??= LostPet::factory()->create([
            'contact_id' => Contact::factory()->create(['email' => 'perdido@test.com']),
            'status' => PostStatus::ACTIVE->value,
            'privacy_level' => 3,
        ]);

        $foundPet = FoundPet::factory()->create([
            'contact_id' => Contact::factory()->create(['email' => 'encontrado@test.com', 'mobile' => '1155550000']),
            'status' => PostStatus::ACTIVE->value,
            'privacy_level' => $foundPrivacy,
        ]);

        return PetComparison::create(array_merge([
            'lost_pet_id' => $lostPet->id,
            'found_pet_id' => $foundPet->id,
            'score' => 900,
            'match' => 92,
            'version' => 6,
            'distance' => 4,
        ], $attributes));
    }

    private function sighting(): PetSightseeing
    {
        $lostPet = LostPet::factory()->create([
            'contact_id' => Contact::factory()->create(['email' => 'perdido@test.com']),
            'status' => PostStatus::ACTIVE->value,
            'privacy_level' => 3,
        ]);

        $seenPet = SeenPet::factory()->create([
            'contact_id' => Contact::factory()->create(['email' => 'avistaje@test.com']),
            'status' => PostStatus::ACTIVE->value,
            'privacy_level' => 3,
        ]);

        return PetSightseeing::create([
            'lost_pet_id' => $lostPet->id,
            'seen_pet_id' => $seenPet->id,
            'score' => 900,
            'match' => 92,
            'version' => 6,
            'distance' => 2,
        ]);
    }

    private function voteUp(PetComparison|PetSightseeing $pair, int $times): void
    {
        foreach (range(1, $times) as $ignored) {
            User::factory()->create()->upVote($pair);
        }
    }

    private function verdictFor(User $viewer, PetComparison|PetSightseeing $pair): ?ContactUnlockVerdict
    {
        $gate = app(ContactUnlockGate::class);
        $unlockPair = $gate->pairOf($viewer, $pair->fresh());

        return $unlockPair === null ? null : $gate->verdict($viewer, $unlockPair);
    }
}
