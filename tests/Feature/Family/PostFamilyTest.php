<?php

namespace Tests\Feature\Family;

use App\Enums\PetPostAbility;
use App\Enums\ReputationLevel;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\PetPostInvitation;
use App\Models\PetPostMember;
use App\Models\SeenPet;
use App\Models\User;
use App\Notifications\InAppNotification;
use App\Services\Posts\FreeLostPostPolicy;
use App\Services\Family\PostFamily;
use App\Services\Inbox\Inbox;
use App\Services\Reputation\ReputationGate;
use App\Settings\FamilySettings;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\Feature\Inbox\BuildsInboxThreads;
use Tests\TestCase;

#[CoversClass(PostFamily::class)]
class PostFamilyTest extends TestCase
{
    use BuildsInboxThreads;
    use DatabaseTransactions;

    private PostFamily $family;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->family = app(PostFamily::class);
    }

    public function test_the_holder_creates_a_one_use_link_that_is_stored_hashed(): void
    {
        $owner = User::factory()->create();
        $post = $this->lostPost($owner);

        $this->assertNull($this->family->inviteBlocker($owner, $post));

        $token = $this->family->invite($owner, $post);

        $invitation = PetPostInvitation::query()->sole();
        $this->assertSame(PetPostInvitation::hashToken($token), $invitation->token_hash);
        $this->assertNotSame($token, $invitation->token_hash);
        $this->assertTrue($invitation->expires_at->between(now()->addHours(71), now()->addHours(73)));
        $this->assertTrue($this->family->findInvitation($token)->is($invitation));
    }

    public function test_only_the_holder_of_an_active_post_with_room_may_invite(): void
    {
        $owner = User::factory()->create();
        $post = $this->lostPost($owner);
        $member = $this->join($post);

        $this->assertNotNull($this->family->inviteBlocker($member, $post));
        $this->assertNotNull($this->family->inviteBlocker(User::factory()->create(), $post));

        $post->update(['status' => PostStatus::REUNITED->value]);
        $this->assertNotNull($this->family->inviteBlocker($owner, $post));
    }

    public function test_a_restricted_holder_cannot_invite(): void
    {
        $owner = User::factory()->create(['reputation_level' => ReputationLevel::Restricted]);

        $this->assertSame(ReputationGate::BLOCKED_MESSAGE, $this->family->inviteBlocker($owner, $this->lostPost($owner)));
    }

    public function test_pending_links_take_a_seat_until_the_family_is_full(): void
    {
        app(FamilySettings::class)->fill(['maxCoManagers' => 2])->save();

        $owner = User::factory()->create();
        $post = $this->lostPost($owner);

        $this->join($post);
        $this->family->invite($owner, $post);

        $this->assertSame(0, $this->family->seatsLeft($post));
        $this->assertSame('Ya no quedan lugares en la familia de este aviso.', $this->family->inviteBlocker($owner, $post));

        PetPostInvitation::query()->update(['expires_at' => now()->subMinute()]);
        $this->assertSame(1, $this->family->seatsLeft($post));
    }

    public function test_inviting_an_existing_account_reaches_only_its_bell(): void
    {
        $owner = User::factory()->create(['name' => 'Laura Pérez']);
        $post = $this->lostPost($owner);
        $invitee = User::factory()->create(['email' => 'rosa@example.com']);

        $this->family->inviteAccount($owner, $post, ' Rosa@Example.com ');

        $invitation = PetPostInvitation::query()->sole();
        $this->assertTrue($invitation->isForAccount());
        $this->assertSame($invitee->id, $invitation->invited_user_id);
        $this->assertSame('r***@example.com', $invitation->invited_email_masked);
        Notification::assertSentTo($invitee, InAppNotification::class);

        $this->assertNull($this->family->acceptBlocker($invitation, $invitee));
        $this->assertSame(PostFamily::INVALID_INVITATION, $this->family->acceptBlocker($invitation, User::factory()->create()));
    }

    public function test_an_unknown_email_looks_the_same_to_the_holder_and_reaches_nobody(): void
    {
        $owner = User::factory()->create();
        $post = $this->lostPost($owner);

        $this->family->inviteAccount($owner, $post, 'nadie@example.com');

        $invitation = PetPostInvitation::query()->sole();
        $this->assertTrue($invitation->isForAccount());
        $this->assertNull($invitation->invited_user_id);
        $this->assertSame('n***@example.com', $invitation->invited_email_masked);
        $this->assertSame(PostFamily::INVALID_INVITATION, $this->family->acceptBlocker($invitation, User::factory()->create()));
        Notification::assertNothingSent();
    }

    public function test_banned_and_blocked_accounts_are_treated_like_unknown_emails(): void
    {
        $owner = User::factory()->create();
        $post = $this->lostPost($owner);
        $banned = User::factory()->create(['email' => 'banned@example.com', 'banned_at' => now()]);
        $blocked = User::factory()->create(['email' => 'blocked@example.com']);
        app(Inbox::class)->block($owner, $blocked);

        $this->family->inviteAccount($owner, $post, 'banned@example.com');
        $this->family->inviteAccount($owner, $post, 'blocked@example.com');

        $this->assertSame(2, PetPostInvitation::query()->whereNull('invited_user_id')->count());
        Notification::assertNothingSent();
    }

    public function test_inviting_the_same_email_twice_reuses_the_pending_invitation(): void
    {
        $owner = User::factory()->create();
        $post = $this->lostPost($owner);
        User::factory()->create(['email' => 'rosa@example.com']);

        $this->family->inviteAccount($owner, $post, 'rosa@example.com');
        $this->family->inviteAccount($owner, $post, 'ROSA@example.com');

        $this->assertSame(1, PetPostInvitation::query()->count());
    }

    public function test_the_holder_is_told_only_what_they_already_know(): void
    {
        $owner = User::factory()->create(['email' => 'laura@example.com']);
        $post = $this->lostPost($owner);
        $member = $this->join($post);

        $this->assertSame('Ese es tu email: el aviso ya está a tu nombre.', $this->family->inviteAccountBlocker($owner, $post, 'Laura@example.com'));
        $this->assertSame('Esa persona ya es parte de la familia del aviso.', $this->family->inviteAccountBlocker($owner, $post, $member->email));
        $this->assertNull($this->family->inviteAccountBlocker($owner, $post, 'nadie@example.com'));
        $this->assertNotNull($this->family->inviteAccountBlocker($member, $post, 'nadie@example.com'));
    }

    public function test_accepting_makes_the_person_a_manager_but_not_the_holder(): void
    {
        $owner = User::factory()->create();
        $post = $this->lostPost($owner);
        $invitee = User::factory()->create(['name' => 'Tía Rosa']);
        $invitation = $this->invitation($owner, $post);

        $this->assertNull($this->family->acceptBlocker($invitation, $invitee));

        $this->family->accept($invitation, $invitee);

        $post->refresh();
        $this->assertTrue($invitee->can(PetPostAbility::Manage, $post));
        $this->assertFalse($invitee->can(PetPostAbility::Own, $post));
        $this->assertSame($invitee->id, $invitation->fresh()->accepted_by_user_id);
        $this->assertSame($owner->id, PetPostMember::query()->sole()->added_by_user_id);

        Notification::assertSentTo($owner, InAppNotification::class);
    }

    public function test_a_link_works_only_once(): void
    {
        $owner = User::factory()->create();
        $post = $this->lostPost($owner);
        $invitation = $this->invitation($owner, $post);

        $this->family->accept($invitation, User::factory()->create());

        $this->assertSame(PostFamily::INVALID_INVITATION, $this->family->acceptBlocker($invitation->fresh(), User::factory()->create()));
    }

    public function test_expired_revoked_and_declined_links_are_dead(): void
    {
        $owner = User::factory()->create();
        $post = $this->lostPost($owner);
        $invitee = User::factory()->create();

        $expired = PetPostInvitation::factory()->expired()->create(['post_id' => $post->id, 'created_by_user_id' => $owner->id]);
        $this->assertSame(PostFamily::INVALID_INVITATION, $this->family->acceptBlocker($expired, $invitee));

        $revoked = $this->invitation($owner, $post);
        $this->family->revoke($owner, $revoked);
        $this->assertSame(PostFamily::INVALID_INVITATION, $this->family->acceptBlocker($revoked->fresh(), $invitee));

        $declined = $this->invitation($owner, $post);
        $this->family->decline($declined, $invitee);
        $this->assertSame(PostFamily::INVALID_INVITATION, $this->family->acceptBlocker($declined->fresh(), $invitee));
    }

    public function test_the_holder_and_existing_members_are_told_where_they_stand(): void
    {
        $owner = User::factory()->create();
        $post = $this->lostPost($owner);
        $member = $this->join($post);
        $invitation = $this->invitation($owner, $post);

        $this->assertSame('Ya sos quien publicó este aviso.', $this->family->acceptBlocker($invitation, $owner));
        $this->assertSame('Ya sos parte de la familia de este aviso.', $this->family->acceptBlocker($invitation, $member));
    }

    public function test_banned_accounts_and_people_the_holder_blocked_see_a_dead_link(): void
    {
        $owner = User::factory()->create();
        $post = $this->lostPost($owner);
        $invitation = $this->invitation($owner, $post);

        $banned = User::factory()->create(['banned_at' => now()]);
        $this->assertSame(PostFamily::INVALID_INVITATION, $this->family->acceptBlocker($invitation, $banned));

        $blocked = User::factory()->create();
        app(Inbox::class)->block($owner, $blocked);
        $this->assertSame(PostFamily::INVALID_INVITATION, $this->family->acceptBlocker($invitation, $blocked));
    }

    public function test_a_closed_post_takes_no_one_new(): void
    {
        $owner = User::factory()->create();
        $post = $this->lostPost($owner);
        $invitation = $this->invitation($owner, $post);

        $post->update(['status' => PostStatus::EXPIRED->value]);

        $this->assertSame(PostFamily::INVALID_INVITATION, $this->family->acceptBlocker($invitation->fresh(), User::factory()->create()));
    }

    public function test_a_new_member_sits_in_the_posts_existing_threads(): void
    {
        $owner = User::factory()->create();
        $post = $this->lostPost($owner);
        $conversation = app(Inbox::class)->startAbout(User::factory()->create(), $post, 'La vi en la plaza.');

        $member = $this->join($post);

        $this->assertNotNull($conversation->fresh()->participantFor($member));
    }

    public function test_threads_started_after_joining_seat_the_whole_family(): void
    {
        $owner = User::factory()->create();
        $post = $this->lostPost($owner);
        $member = $this->join($post);

        $conversation = app(Inbox::class)->startAbout(User::factory()->create(), $post->fresh(), 'La vi en la plaza.');

        $this->assertNotNull($conversation->fresh()->participantFor($member));
        $this->assertSame('Esta publicación es tuya.', app(Inbox::class)->startBlocker($member, $post->fresh()));
    }

    public function test_leaving_drops_the_family_threads_but_keeps_ones_they_started(): void
    {
        $owner = User::factory()->create();
        $post = $this->lostPost($owner);
        $member = User::factory()->create();
        $theirs = app(Inbox::class)->startAbout($member, $post, 'Hola, soy la vecina.');
        $other = app(Inbox::class)->startAbout(User::factory()->create(), $post, 'La vi.');

        $this->family->accept($this->invitation($owner, $post), $member);
        $this->assertNotNull($other->fresh()->participantFor($member));

        $this->family->leave($member, $post->fresh());

        $this->assertFalse($member->can(PetPostAbility::Manage, $post->fresh()));
        $this->assertNull($other->fresh()->participantFor($member));
        $this->assertNotNull($theirs->fresh()->participantFor($member));
        $this->assertSoftDeleted(PetPostMember::query()->withTrashed()->sole());
        Notification::assertSentTo($owner, InAppNotification::class);
    }

    public function test_the_holder_removes_a_member(): void
    {
        $owner = User::factory()->create();
        $post = $this->lostPost($owner);
        $member = $this->join($post);

        $this->family->remove($owner, PetPostMember::query()->sole());

        $this->assertFalse($member->can(PetPostAbility::Manage, $post->fresh()));
        Notification::assertSentTo($member, InAppNotification::class);
    }

    public function test_the_offered_member_takes_the_post_over_and_the_holder_stays_in_the_family(): void
    {
        $owner = User::factory()->create();
        $post = $this->lostPost($owner);
        $member = $this->join($post);

        $this->assertNotNull($this->family->takeOverBlocker($member, $post));

        $this->family->offerTransfer($owner, PetPostMember::query()->sole());
        $this->assertNull($this->family->takeOverBlocker($member, $post));

        $this->family->takeOver($member, $post);

        $post->refresh();
        $this->assertSame($member->id, $post->user_id);
        $this->assertTrue($owner->can(PetPostAbility::Manage, $post));
        $this->assertFalse($owner->can(PetPostAbility::Own, $post));
        $this->assertSame([$owner->id], $post->coManagers()->pluck('user_id')->all());
    }

    public function test_taking_over_a_lost_post_respects_one_lost_post_per_account(): void
    {
        $owner = User::factory()->create();
        $post = $this->lostPost($owner);
        $member = $this->join($post);
        LostPet::factory()->create(['user_id' => $member->id, 'published_at' => now()]);

        $this->family->offerTransfer($owner, PetPostMember::query()->sole());

        $this->assertStringContainsString('Ya tenés un aviso', (string) $this->family->takeOverBlocker($member, $post));
    }

    public function test_handing_a_lost_post_over_does_not_free_the_former_holders_slot(): void
    {
        $owner = User::factory()->create();
        $post = $this->lostPost($owner, ['published_at' => now()]);
        $member = $this->join($post);
        $policy = app(FreeLostPostPolicy::class);

        $this->family->offerTransfer($owner, PetPostMember::query()->sole());
        $this->family->takeOver($member, $post);

        $this->assertFalse($policy->allows($owner->fresh()));
        $this->assertFalse($policy->allows($member->fresh()));
    }

    public function test_the_slot_stays_used_after_the_former_holder_leaves_the_family(): void
    {
        $owner = User::factory()->create();
        $post = $this->lostPost($owner, ['published_at' => now()]);
        $member = $this->join($post);

        $this->family->offerTransfer($owner, PetPostMember::query()->sole());
        $this->family->takeOver($member, $post);
        $this->family->leave($owner, $post->fresh());

        $this->assertSame(1, app(FreeLostPostPolicy::class)->used($owner->fresh()));
    }

    public function test_a_post_handed_back_counts_once(): void
    {
        $owner = User::factory()->create();
        $post = $this->lostPost($owner, ['published_at' => now()]);
        $member = $this->join($post);

        $this->family->offerTransfer($owner, PetPostMember::query()->sole());
        $this->family->takeOver($member, $post);
        $this->family->offerTransfer($member, $post->fresh()->coManagers()->sole());
        $this->family->takeOver($owner, $post->fresh());

        $this->assertSame($owner->id, $post->fresh()->user_id);
        $this->assertSame(1, app(FreeLostPostPolicy::class)->used($owner->fresh()));
    }

    public function test_plain_co_managers_keep_their_own_slot(): void
    {
        $post = $this->lostPost(User::factory()->create(), ['published_at' => now()]);
        $member = $this->join($post);

        $this->assertTrue(app(FreeLostPostPolicy::class)->allows($member));
    }

    public function test_a_new_offer_replaces_the_previous_one(): void
    {
        $owner = User::factory()->create();
        $post = $this->lostPost($owner);
        $first = $this->join($post);
        $second = $this->join($post);

        $this->family->offerTransfer($owner, $post->coManagers()->where('user_id', $first->id)->sole());
        $this->family->offerTransfer($owner, $post->coManagers()->where('user_id', $second->id)->sole());

        $this->assertNull($this->family->pendingTransferFor($first, $post));
        $this->assertNotNull($this->family->pendingTransferFor($second, $post));
    }

    public function test_the_longest_standing_member_inherits_when_the_holder_deletes_their_account(): void
    {
        $owner = User::factory()->create();
        $post = $this->lostPost($owner);
        $elder = $this->join($post);
        $this->travel(1)->hours();
        $this->join($post);

        $this->assertSame(1, $this->family->handOverOnAccountDeletion($owner));

        $post->refresh();
        $this->assertSame($elder->id, $post->user_id);
        $this->assertSame(1, $post->coManagers()->count());
    }

    public function test_dropping_memberships_takes_the_person_out_of_every_family(): void
    {
        $member = User::factory()->create();
        $lost = $this->lostPost(User::factory()->create());
        $found = FoundPet::factory()->create(['user_id' => User::factory()->create()->id, 'status' => PostStatus::ACTIVE->value]);
        $this->family->accept($this->invitation($lost->user, $lost), $member);
        $this->family->accept($this->invitation($found->user, $found), $member);

        $this->family->dropMemberships($member);

        $this->assertSame(0, PetPostMember::query()->where('user_id', $member->id)->count());
    }

    public function test_a_banned_member_no_longer_manages(): void
    {
        $post = $this->lostPost(User::factory()->create());
        $member = $this->join($post);

        $member->forceFill(['banned_at' => now()])->save();

        $this->assertFalse($member->can(PetPostAbility::Manage, $post->fresh()));
    }

    public function test_sightings_have_no_family(): void
    {
        $seen = SeenPet::factory()->create(['user_id' => User::factory()->create()->id]);
        PetPostMember::factory()->create([
            'post_type' => $seen->getMorphClass(),
            'post_id' => $seen->id,
            'user_id' => $outsider = User::factory()->create(),
        ]);

        $this->assertFalse($outsider->can(PetPostAbility::Manage, $seen));
    }

    public function test_managed_by_lists_held_and_co_managed_posts(): void
    {
        $user = User::factory()->create();
        $held = $this->lostPost($user);
        $coManaged = $this->lostPost(User::factory()->create());
        $this->lostPost(User::factory()->create());
        $this->family->accept($this->invitation($coManaged->user, $coManaged), $user);

        $this->assertEqualsCanonicalizing([$held->id, $coManaged->id], LostPet::query()->managedBy($user)->pluck('id')->all());
    }

    private function invitation(User $owner, LostPet|FoundPet $post): PetPostInvitation
    {
        $token = $this->family->invite($owner, $post);

        return $this->family->findInvitation($token);
    }

    private function join(LostPet|FoundPet $post): User
    {
        $member = User::factory()->create();
        $this->family->accept($this->invitation($post->user, $post), $member);
        $post->unsetRelation('coManagers');

        return $member;
    }
}
