<?php

namespace Tests\Feature\Family;

use App\Http\Controllers\Admin\FamiliesAdminController;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\PetPostInvitation;
use App\Models\PetPostMember;
use App\Models\User;
use App\Notifications\InAppNotification;
use App\Services\Family\FamilyRoster;
use App\Services\Family\PostFamily;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\Feature\Inbox\BuildsInboxThreads;
use Tests\TestCase;

#[CoversClass(FamiliesAdminController::class)]
#[CoversClass(FamilyRoster::class)]
class FamiliesAdminTest extends TestCase
{
    use BuildsInboxThreads;
    use DatabaseTransactions;

    private PostFamily $family;

    protected function setUp(): void
    {
        parent::setUp();

        $this->family = app(PostFamily::class);
    }

    public function test_only_people_who_manage_posts_reach_the_panel(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.families.index'))
            ->assertForbidden();

        $this->actingAs($this->moderatorOfPosts())
            ->get(route('admin.families.index'))
            ->assertOk()
            ->assertSee('Familias de avisos');
    }

    public function test_the_panel_lists_posts_with_a_family_and_their_totals(): void
    {
        $post = $this->lostPost(User::factory()->create(['name' => 'Laura Pérez']), ['pet_name' => 'Toby']);
        $this->join($post);
        $this->family->invite($post->user, $post);
        $this->lostPost(User::factory()->create(), ['pet_name' => 'Sin familia']);

        $this->actingAs($this->moderatorOfPosts())
            ->get(route('admin.families.index'))
            ->assertOk()
            ->assertSee('MMN '.$post->petable_id)
            ->assertSee('Toby')
            ->assertSee('Titular: Laura Pérez')
            ->assertSee('1 co-gestor')
            ->assertSee('1 invitación pendiente')
            ->assertDontSee('Sin familia');

        $stats = app(FamilyRoster::class)->stats();
        $this->assertSame(1, $stats['families']);
        $this->assertSame(1, $stats['members']);
        $this->assertSame(1, $stats['pendingLinks']);
    }

    public function test_search_finds_a_family_by_mmn_or_by_a_members_email(): void
    {
        $post = $this->lostPost(User::factory()->create(), ['pet_name' => 'Toby']);
        $member = $this->join($post);
        $other = $this->lostPost(User::factory()->create(), ['pet_name' => 'Luna']);
        $this->join($other);
        $moderator = $this->moderatorOfPosts();

        $this->actingAs($moderator)->get(route('admin.families.index', ['q' => 'MMN '.$post->petable_id]))
            ->assertSee('Toby')
            ->assertDontSee('Luna');

        $this->actingAs($moderator)->get(route('admin.families.index', ['q' => $member->email]))
            ->assertSee('Toby')
            ->assertDontSee('Luna');

        $this->actingAs($moderator)->get(route('admin.families.index', ['q' => 'nadie@example.com']))
            ->assertSee('No encontramos familias con esa búsqueda.');
    }

    public function test_the_detail_shows_people_invitations_and_activity(): void
    {
        $owner = User::factory()->create(['name' => 'Laura Pérez']);
        $post = $this->lostPost($owner);
        $member = $this->join($post);
        $leaver = $this->join($post);
        $this->family->leave($leaver, $post->fresh());
        $this->family->inviteAccount($owner, $post, 'nadie@example.com');

        $this->actingAs($this->moderatorOfPosts())
            ->get(route('admin.families.show', ['perdido', $post->id]))
            ->assertOk()
            ->assertSee('Laura Pérez')
            ->assertSee($member->email)
            ->assertSee('salió el')
            ->assertSee('Email n***@example.com')
            ->assertSee('(no llegó a nadie)')
            ->assertSee('Aceptada')
            ->assertSee('Pendiente')
            ->assertSee('se sumó a la familia del aviso');
    }

    public function test_found_posts_have_their_own_detail_and_unknown_ones_404(): void
    {
        $found = FoundPet::factory()->create(['user_id' => User::factory()->create()->id, 'status' => PostStatus::ACTIVE->value]);
        $this->join($found);
        $moderator = $this->moderatorOfPosts();

        $this->actingAs($moderator)->get(route('admin.families.show', ['encontrado', $found->id]))->assertOk();
        $this->actingAs($moderator)->get(route('admin.families.show', ['perdido', 999999]))->assertNotFound();
    }

    public function test_the_team_removes_a_member_and_the_member_is_told(): void
    {
        Notification::fake();

        $post = $this->lostPost(User::factory()->create());
        $member = $this->join($post);

        $this->actingAs($this->moderatorOfPosts())
            ->delete(route('admin.families.members.remove', ['perdido', $post->id, PetPostMember::query()->sole()]))
            ->assertRedirect(route('admin.families.show', ['perdido', $post->id]));

        $this->assertFalse($post->fresh()->isCoManagedBy($member));
        Notification::assertSentTo($member, InAppNotification::class, fn (InAppNotification $notification): bool => str_contains((string) $notification->body, 'El equipo'));
    }

    public function test_the_team_revokes_a_pending_invitation(): void
    {
        $post = $this->lostPost(User::factory()->create());
        $this->family->invite($post->user, $post);
        $invitation = PetPostInvitation::query()->sole();

        $this->actingAs($this->moderatorOfPosts())
            ->delete(route('admin.families.invitations.revoke', ['perdido', $post->id, $invitation]))
            ->assertRedirect();

        $this->assertNotNull($invitation->fresh()->revoked_at);
    }

    public function test_a_member_of_another_post_cannot_be_removed_through_this_one(): void
    {
        $post = $this->lostPost(User::factory()->create());
        $elsewhere = $this->lostPost(User::factory()->create());
        $this->join($elsewhere);

        $this->actingAs($this->moderatorOfPosts())
            ->delete(route('admin.families.members.remove', ['perdido', $post->id, PetPostMember::query()->sole()]))
            ->assertNotFound();
    }

    public function test_the_admin_dashboard_links_to_the_panel(): void
    {
        $moderator = $this->moderatorOfPosts();
        $this->join($this->lostPost(User::factory()->create()));

        $this->actingAs($moderator)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Familias de avisos · 1')
            ->assertSee(route('admin.families.index'), false);
    }

    private function moderatorOfPosts(): User
    {
        Permission::findOrCreate('manage posts');

        $user = User::factory()->create();
        $user->givePermissionTo('manage posts');

        return $user;
    }

    private function join(LostPet|FoundPet $post): User
    {
        $member = User::factory()->create();
        $this->family->accept($this->family->findInvitation($this->family->invite($post->user, $post)), $member);
        $post->unsetRelation('coManagers');

        return $member;
    }
}
