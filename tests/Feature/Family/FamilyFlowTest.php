<?php

namespace Tests\Feature\Family;

use App\Enums\NotificationType;
use App\Events\PetMatchDetected;
use App\Http\Controllers\Family\FamilyInvitationController;
use App\Http\Controllers\Family\PetFamilyController;
use App\Listeners\NotifyUserOfMatch;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\PetComparison;
use App\Models\PetPostInvitation;
use App\Models\PetPostMember;
use App\Models\User;
use App\Services\AccountDeletion\DeleteAccountService;
use App\Services\Family\PostFamily;
use App\Services\Inbox\Inbox;
use App\Services\Intake\IntakeGate;
use App\Utils\Enums\PostStatus;
use App\View\Components\Pet\V2\FamilyPanel;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\Feature\Inbox\BuildsInboxThreads;
use Tests\TestCase;

#[CoversClass(FamilyInvitationController::class)]
#[CoversClass(PetFamilyController::class)]
#[CoversClass(FamilyPanel::class)]
class FamilyFlowTest extends TestCase
{
    use BuildsInboxThreads;
    use DatabaseTransactions;

    public function test_the_holder_creates_a_link_and_sees_it_once_with_a_whatsapp_button(): void
    {
        $owner = User::factory()->create();
        $post = $this->lostPost($owner);

        $response = $this->actingAs($owner)->post(route('pet.family.invite', $post->petable));

        $response->assertRedirect(route('pet.profile', $post->petable).'#familia');
        $link = session('family_link');
        $this->assertStringContainsString('/familia/unirme/', $link);

        $this->actingAs($owner)->get(route('pet.profile', $post->petable))
            ->assertOk()
            ->assertSee('data-family-panel', false)
            ->assertSee('Compartir por WhatsApp')
            ->assertSee('https://wa.me/?text=', false);
    }

    public function test_someone_else_cannot_create_links_for_the_post(): void
    {
        $post = $this->lostPost(User::factory()->create());

        $this->actingAs(User::factory()->create())
            ->post(route('pet.family.invite', $post->petable))
            ->assertSessionHas('family_error');

        $this->assertSame(0, PetPostInvitation::query()->count());
    }

    public function test_a_guest_sees_the_invitation_and_is_brought_back_after_signing_in(): void
    {
        $owner = User::factory()->create(['name' => 'Laura Pérez']);
        $post = $this->lostPost($owner);
        $token = app(PostFamily::class)->invite($owner, $post);

        $this->get(route('family.invitation.show', $token))
            ->assertOk()
            ->assertSee('Te invitaron a buscar a Toby')
            ->assertSee('Laura Pérez')
            ->assertSee('Crear cuenta');

        $this->assertSame(route('family.invitation.show', $token), session('url.intended'));
    }

    public function test_an_unknown_token_shows_a_generic_message(): void
    {
        $this->get(route('family.invitation.show', 'nope'))
            ->assertOk()
            ->assertSee(PostFamily::INVALID_INVITATION);
    }

    public function test_an_unverified_account_verifies_before_seeing_the_invitation(): void
    {
        $post = $this->lostPost($owner = User::factory()->create());
        $token = app(PostFamily::class)->invite($owner, $post);

        $this->actingAs(User::factory()->unverified()->create())
            ->get(route('family.invitation.show', $token))
            ->assertRedirect(route('verification.notice'));
    }

    public function test_accepting_from_the_page_joins_the_family(): void
    {
        $owner = User::factory()->create();
        $post = $this->lostPost($owner);
        $token = app(PostFamily::class)->invite($owner, $post);
        $invitee = User::factory()->create();

        $this->actingAs($invitee)->get(route('family.invitation.show', $token))
            ->assertOk()
            ->assertSee('Sumarme a la familia');

        $this->actingAs($invitee)->post(route('family.invitation.accept', $token))
            ->assertRedirect(route('pet.profile', $post->petable_id).'#familia');

        $this->assertTrue($post->fresh()->isCoManagedBy($invitee));

        $this->actingAs($invitee)->get(route('pet.profile', $post->petable))
            ->assertOk()
            ->assertSee('Dejar de gestionar este aviso')
            ->assertDontSee('Crear link para sumar a alguien');
    }

    public function test_a_used_link_cannot_be_accepted_again(): void
    {
        $owner = User::factory()->create();
        $post = $this->lostPost($owner);
        $token = app(PostFamily::class)->invite($owner, $post);

        $this->actingAs(User::factory()->create())->post(route('family.invitation.accept', $token));

        $this->actingAs(User::factory()->create())->post(route('family.invitation.accept', $token))
            ->assertRedirect(route('family.invitation.show', $token))
            ->assertSessionHas('family_error', PostFamily::INVALID_INVITATION);

        $this->assertSame(1, PetPostMember::query()->count());
    }

    public function test_declining_kills_the_link(): void
    {
        $owner = User::factory()->create();
        $post = $this->lostPost($owner);
        $token = app(PostFamily::class)->invite($owner, $post);

        $this->actingAs(User::factory()->create())->post(route('family.invitation.decline', $token))
            ->assertRedirect(route('home'));

        $this->assertNotNull(PetPostInvitation::query()->sole()->declined_at);
    }

    public function test_the_holder_invites_by_email_and_always_gets_the_same_answer(): void
    {
        $owner = User::factory()->create();
        $post = $this->lostPost($owner);
        User::factory()->create(['email' => 'rosa@example.com']);
        $expected = 'Si hay una cuenta con ese email, le avisamos en la campanita. La invitación vence en unos días.';

        $this->actingAs($owner)->post(route('pet.family.invite-account', $post->petable), ['email' => 'rosa@example.com'])
            ->assertSessionHas('family', $expected);
        $this->actingAs($owner)->post(route('pet.family.invite-account', $post->petable), ['email' => 'nadie@example.com'])
            ->assertSessionHas('family', $expected);

        $this->actingAs($owner)->get(route('pet.profile', $post->petable))
            ->assertSee('Para r***@example.com')
            ->assertSee('Para n***@example.com');
    }

    public function test_an_invalid_email_is_rejected(): void
    {
        $owner = User::factory()->create();
        $post = $this->lostPost($owner);

        $this->actingAs($owner)->post(route('pet.family.invite-account', $post->petable), ['email' => 'no-es-un-email'])
            ->assertSessionHasErrors('email');

        $this->assertSame(0, PetPostInvitation::query()->count());
    }

    public function test_the_invited_account_joins_from_the_bell_link(): void
    {
        $owner = User::factory()->create();
        $post = $this->lostPost($owner);
        $invitee = User::factory()->create(['email' => 'rosa@example.com']);
        app(PostFamily::class)->inviteAccount($owner, $post, 'rosa@example.com');
        $invitation = PetPostInvitation::query()->sole();

        $this->assertSame(route('family.account-invitation.show', $invitation), $invitee->notifications()->sole()->data['url']);

        $this->actingAs($invitee)->get(route('family.account-invitation.show', $invitation))
            ->assertOk()
            ->assertSee('Te invitaron a buscar a Toby')
            ->assertSee('Sumarme a la familia');

        $this->actingAs($invitee)->post(route('family.account-invitation.accept', $invitation))
            ->assertRedirect(route('pet.profile', $post->petable_id).'#familia');

        $this->assertTrue($post->fresh()->isCoManagedBy($invitee));
    }

    public function test_someone_else_cannot_open_or_take_an_account_invitation(): void
    {
        $owner = User::factory()->create();
        $post = $this->lostPost($owner);
        User::factory()->create(['email' => 'rosa@example.com']);
        app(PostFamily::class)->inviteAccount($owner, $post, 'rosa@example.com');
        $invitation = PetPostInvitation::query()->sole();
        $intruder = User::factory()->create();

        $this->actingAs($intruder)->get(route('family.account-invitation.show', $invitation))
            ->assertOk()
            ->assertSee(PostFamily::INVALID_INVITATION)
            ->assertDontSee('Sumarme a la familia');

        $this->actingAs($intruder)->post(route('family.account-invitation.accept', $invitation))
            ->assertSessionHas('family_error', PostFamily::INVALID_INVITATION);

        $this->actingAs($intruder)->post(route('family.account-invitation.decline', $invitation));
        $this->assertNull($invitation->fresh()->declined_at);
        $this->assertFalse($post->fresh()->isCoManagedBy($intruder));
    }

    public function test_the_invited_account_declines(): void
    {
        $owner = User::factory()->create();
        $post = $this->lostPost($owner);
        $invitee = User::factory()->create(['email' => 'rosa@example.com']);
        app(PostFamily::class)->inviteAccount($owner, $post, 'rosa@example.com');
        $invitation = PetPostInvitation::query()->sole();

        $this->actingAs($invitee)->post(route('family.account-invitation.decline', $invitation))->assertRedirect(route('home'));

        $this->assertNotNull($invitation->fresh()->declined_at);
    }

    public function test_the_holder_revokes_a_link_and_removes_a_member(): void
    {
        $owner = User::factory()->create();
        $post = $this->lostPost($owner);
        $member = $this->join($post);
        app(PostFamily::class)->invite($owner, $post);
        $invitation = PetPostInvitation::query()->whereNull('accepted_at')->sole();

        $this->actingAs($owner)->delete(route('pet.family.revoke', [$post->petable, $invitation]))->assertRedirect();
        $this->assertNotNull($invitation->fresh()->revoked_at);

        $this->actingAs($owner)->delete(route('pet.family.remove', [$post->petable, PetPostMember::query()->sole()]))->assertRedirect();
        $this->assertFalse($post->fresh()->isCoManagedBy($member));
    }

    public function test_a_member_cannot_remove_others_or_touch_links(): void
    {
        $owner = User::factory()->create();
        $post = $this->lostPost($owner);
        $member = $this->join($post);
        $other = $this->join($post);

        $this->actingAs($member)
            ->delete(route('pet.family.remove', [$post->petable, $post->coManagers()->where('user_id', $other->id)->sole()]))
            ->assertForbidden();

        $this->actingAs($member)
            ->post(route('pet.family.transfer.offer', [$post->petable, $post->coManagers()->where('user_id', $other->id)->sole()]))
            ->assertForbidden();
    }

    public function test_members_of_another_post_cannot_be_removed_through_this_one(): void
    {
        $owner = User::factory()->create();
        $post = $this->lostPost($owner);
        $elsewhere = $this->lostPost(User::factory()->create());
        $this->join($elsewhere);

        $this->actingAs($owner)
            ->delete(route('pet.family.remove', [$post->petable, PetPostMember::query()->sole()]))
            ->assertForbidden();
    }

    public function test_a_member_leaves_from_the_post(): void
    {
        $post = $this->lostPost(User::factory()->create());
        $member = $this->join($post);

        $this->actingAs($member)->post(route('pet.family.leave', $post->petable))
            ->assertRedirect(route('pet.profile', $post->petable));

        $this->assertFalse($post->fresh()->isCoManagedBy($member));
    }

    public function test_the_post_changes_hands_through_an_offer(): void
    {
        $owner = User::factory()->create();
        $post = $this->lostPost($owner);
        $member = $this->join($post);

        $this->actingAs($owner)->post(route('pet.family.transfer.offer', [$post->petable, PetPostMember::query()->sole()]));

        $this->actingAs($member)->get(route('pet.profile', $post->petable))->assertSee('Te ofrecen quedarte a cargo del aviso');

        $this->actingAs($member)->post(route('pet.family.transfer.accept', $post->petable))->assertSessionHas('family');

        $this->assertSame($member->id, $post->fresh()->user_id);
    }

    public function test_accepting_without_an_offer_is_refused(): void
    {
        $post = $this->lostPost(User::factory()->create());
        $member = $this->join($post);

        $this->actingAs($member)->post(route('pet.family.transfer.accept', $post->petable))->assertSessionHas('family_error');

        $this->assertNotSame($member->id, $post->fresh()->user_id);
    }

    public function test_co_managed_posts_show_on_the_dashboard_with_a_badge(): void
    {
        $post = $this->lostPost(User::factory()->create(), ['pet_name' => 'Toby']);
        $member = $this->join($post);

        $this->actingAs($member)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Toby')
            ->assertSee('Co-gestionás');
    }

    public function test_the_person_who_wrote_in_sees_family_replies_signed_by_the_family(): void
    {
        $owner = User::factory()->create(['name' => 'Laura Pérez']);
        $post = $this->lostPost($owner);
        $member = $this->join($post);
        $finder = User::factory()->create(['name' => 'Marta Gómez']);
        $inbox = app(Inbox::class);
        $conversation = $inbox->startAbout($finder, $post, 'La vi en la plaza.');

        $inbox->send($conversation->fresh(), User::query()->find($member->id), 'Gracias, ¿dónde exactamente?');

        $this->actingAs($finder)->get(route('inbox.show', $conversation))
            ->assertOk()
            ->assertSee('Familia de Toby · '.explode(' ', $member->name)[0]);

        $this->actingAs($member)->get(route('inbox.show', $conversation))
            ->assertOk()
            ->assertSee('Marta Gómez');
    }

    public function test_a_detected_match_reaches_co_managers_in_the_bell(): void
    {
        $post = $this->lostPost(User::factory()->create());
        $member = $this->join($post);

        $comparison = PetComparison::create([
            'lost_pet_id' => $post->id,
            'found_pet_id' => FoundPet::factory()->create(['user_id' => User::factory()])->id,
            'score' => 85,
            'match' => 85,
            'version' => 1,
        ]);

        app(NotifyUserOfMatch::class)->handle(new PetMatchDetected($comparison));

        $this->assertSame(NotificationType::MatchDetected->value, $member->notifications()->latest()->first()->data['type']);
    }

    public function test_a_co_manager_counts_as_having_posted_for_the_intake_wall(): void
    {
        $post = $this->lostPost(User::factory()->create());
        $member = $this->join($post);

        $this->assertTrue(app(IntakeGate::class)->hasPosted($member));
    }

    public function test_deleting_the_holders_account_hands_the_post_to_the_family(): void
    {
        $owner = User::factory()->create();
        $post = $this->lostPost($owner);
        $member = $this->join($post);

        $summary = app(DeleteAccountService::class)->execute($owner, 'Me voy de la plataforma.');

        $this->assertSame(1, $summary['posts_handed_over']);
        $this->assertSame($member->id, $post->fresh()->user_id);
    }

    public function test_banning_a_member_takes_them_out_of_the_family(): void
    {
        $post = $this->lostPost(User::factory()->create());
        $member = $this->join($post);

        app(PostFamily::class)->dropMemberships($member);

        $this->assertFalse($post->fresh()->isCoManagedBy($member));
    }

    public function test_a_closed_post_offers_no_new_links(): void
    {
        $owner = User::factory()->create();
        $post = $this->lostPost($owner, ['status' => PostStatus::REUNITED->value]);

        $this->actingAs($owner)->get(route('pet.profile', $post->petable))
            ->assertOk()
            ->assertDontSee('Crear link para sumar a alguien');
    }

    private function join(LostPet $post): User
    {
        $family = app(PostFamily::class);
        $member = User::factory()->create();
        $family->accept($family->findInvitation($family->invite($post->user, $post)), $member);

        return $member;
    }
}
