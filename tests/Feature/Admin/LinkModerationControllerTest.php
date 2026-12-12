<?php

namespace Tests\Feature\Admin;

use App\Http\Controllers\Admin\LinkModerationController;
use App\Models\Link;
use App\Models\LostPet;
use App\Models\User;
use App\Utils\Enums\LinkStatus;
use App\Utils\Enums\LinkVisibility;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(LinkModerationController::class)]
class LinkModerationControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Permission::findOrCreate('add links');
    }

    private function moderator(): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->givePermissionTo('add links');

        return $user;
    }

    private function pendingLink(): Link
    {
        return Link::factory()->unverified()->create([
            'linkable_type' => LostPet::class,
            'linkable_id' => LostPet::factory()->create()->id,
            'url' => 'https://diario-local.example/nota',
        ]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('admin.links.index'))->assertRedirect(route('login'));
    }

    public function test_user_without_permission_is_forbidden(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)->get(route('admin.links.index'))->assertForbidden();
    }

    public function test_queue_lists_links_waiting_for_review(): void
    {
        $pending = $this->pendingLink();
        Link::factory()->create([
            'linkable_type' => LostPet::class,
            'linkable_id' => LostPet::factory()->create()->id,
            'url' => 'https://www.facebook.com/ya-verificado',
        ]);

        $this->actingAs($this->moderator())
            ->get(route('admin.links.index'))
            ->assertOk()
            ->assertSee($pending->destinationHost())
            ->assertDontSee('ya-verificado');
    }

    public function test_moderator_approves_a_link(): void
    {
        $link = $this->pendingLink();
        $moderator = $this->moderator();

        $this->actingAs($moderator)
            ->post(route('admin.links.approve', $link))
            ->assertRedirect();

        $link->refresh();

        $this->assertSame(LinkStatus::SAFE, $link->status);
        $this->assertSame(LinkVisibility::VISIBILITY_PUBLIC, $link->visibility);
        $this->assertSame($moderator->id, $link->reviewed_by_user_id);
        $this->assertNotNull($link->reviewed_at);
    }

    public function test_moderator_rejects_a_link(): void
    {
        $link = $this->pendingLink();

        $this->actingAs($this->moderator())
            ->post(route('admin.links.reject', $link))
            ->assertRedirect();

        $link->refresh();

        $this->assertSame(LinkStatus::UNSAFE, $link->status);
        $this->assertFalse($link->isPublished());
    }

    public function test_moderator_flags_a_link(): void
    {
        $link = Link::factory()->create([
            'linkable_type' => LostPet::class,
            'linkable_id' => LostPet::factory()->create()->id,
        ]);

        $this->actingAs($this->moderator())
            ->post(route('admin.links.flag', $link))
            ->assertRedirect();

        $this->assertSame(LinkStatus::FLAGGED, $link->refresh()->status);
    }

    public function test_moderator_deletes_a_link(): void
    {
        $link = $this->pendingLink();

        $this->actingAs($this->moderator())
            ->delete(route('admin.links.destroy', $link))
            ->assertRedirect();

        $this->assertSoftDeleted('links', ['id' => $link->id]);
    }

    public function test_approval_is_recorded_in_the_case_activity_log(): void
    {
        $link = $this->pendingLink();

        $this->actingAs($this->moderator())->post(route('admin.links.approve', $link));

        $this->assertDatabaseHas('activity_log', [
            'subject_type' => LostPet::class,
            'subject_id' => $link->linkable_id,
            'description' => "aprobó el enlace externo a {$link->destinationHost()}",
        ]);
    }
}
