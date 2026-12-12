<?php

namespace Tests\Feature;

use App\Http\Controllers\PetLinksController;
use App\Models\Link;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\User;
use App\Utils\Enums\LinkSource;
use App\Utils\Enums\LinkStatus;
use App\Utils\Enums\LinkVisibility;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(PetLinksController::class)]
class PetLinksControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Permission::findOrCreate('add links');
        Permission::findOrCreate('system');
    }

    private function caseFor(User $owner): LostPet
    {
        return LostPet::factory()->create([
            'user_id' => $owner->id,
        ]);
    }

    private function verifiedUser(): User
    {
        return User::factory()->create(['email_verified_at' => now()]);
    }

    public function test_guest_cannot_add_a_link(): void
    {
        $lostPet = LostPet::factory()->create();

        $this->post(route('pets.links.store', $lostPet->petable), ['url' => 'https://facebook.com/x'])
            ->assertRedirect(route('login'));

        $this->assertDatabaseCount('links', 0);
    }

    public function test_owner_adds_an_allowlisted_link_and_it_is_published_immediately(): void
    {
        $owner = $this->verifiedUser();
        $lostPet = $this->caseFor($owner);

        $this->actingAs($owner)
            ->post(route('pets.links.store', $lostPet->petable), [
                'url' => 'www.facebook.com/groups/123/posts/456',
                'name' => 'Grupo del barrio',
            ])
            ->assertRedirect(route('pet.profile', $lostPet->petable).'#enlaces');

        $link = Link::first();

        $this->assertSame('https://www.facebook.com/groups/123/posts/456', $link->url);
        $this->assertSame('Grupo del barrio', $link->name);
        $this->assertSame(LinkStatus::SAFE, $link->status);
        $this->assertSame(LinkVisibility::VISIBILITY_PUBLIC, $link->visibility);
        $this->assertSame(LinkSource::OWNER, $link->source);
        $this->assertSame($owner->id, $link->created_by_user_id);
    }

    public function test_unknown_domain_is_stored_hidden_until_review(): void
    {
        $owner = $this->verifiedUser();
        $lostPet = $this->caseFor($owner);

        $this->actingAs($owner)
            ->post(route('pets.links.store', $lostPet->petable), ['url' => 'https://diario-local.example/nota'])
            ->assertRedirect();

        $link = Link::first();

        $this->assertSame(LinkStatus::UNVERIFIED, $link->status);
        $this->assertFalse($link->isPublished());
    }

    public function test_dangerous_and_shortened_urls_are_rejected_by_validation(): void
    {
        $owner = $this->verifiedUser();
        $lostPet = $this->caseFor($owner);

        $this->actingAs($owner)
            ->post(route('pets.links.store', $lostPet->petable), ['url' => 'javascript:alert(1)'])
            ->assertSessionHasErrors('url');

        $this->actingAs($owner)
            ->post(route('pets.links.store', $lostPet->petable), ['url' => 'https://bit.ly/abc'])
            ->assertSessionHasErrors('url');

        $this->assertDatabaseCount('links', 0);
    }

    public function test_another_user_cannot_add_a_link_to_someone_elses_case(): void
    {
        $lostPet = $this->caseFor($this->verifiedUser());
        $stranger = $this->verifiedUser();

        $this->actingAs($stranger)
            ->post(route('pets.links.store', $lostPet->petable), ['url' => 'https://facebook.com/x'])
            ->assertForbidden();

        $this->assertDatabaseCount('links', 0);
    }

    public function test_staff_can_add_a_link_to_any_case(): void
    {
        $lostPet = $this->caseFor($this->verifiedUser());
        $staff = $this->verifiedUser();
        $staff->givePermissionTo('add links');

        $this->actingAs($staff)
            ->post(route('pets.links.store', $lostPet->petable), ['url' => 'https://instagram.com/p/abc'])
            ->assertRedirect();

        $this->assertSame(LinkSource::STAFF, Link::first()->source);
    }

    public function test_the_same_url_is_not_stored_twice(): void
    {
        $owner = $this->verifiedUser();
        $lostPet = $this->caseFor($owner);

        foreach ([1, 2] as $ignored) {
            $this->actingAs($owner)
                ->post(route('pets.links.store', $lostPet->petable), ['url' => 'https://facebook.com/x']);
        }

        $this->assertDatabaseCount('links', 1);
    }

    public function test_the_per_post_cap_is_enforced(): void
    {
        config(['links.max_per_post' => 2]);

        $owner = $this->verifiedUser();
        $lostPet = $this->caseFor($owner);

        Link::factory()->count(2)->create([
            'linkable_type' => LostPet::class,
            'linkable_id' => $lostPet->id,
        ]);

        $this->actingAs($owner)
            ->post(route('pets.links.store', $lostPet->petable), ['url' => 'https://facebook.com/otro'])
            ->assertSessionHas('links_error');

        $this->assertDatabaseCount('links', 2);
    }

    public function test_owner_deletes_their_link(): void
    {
        $owner = $this->verifiedUser();
        $lostPet = $this->caseFor($owner);
        $link = Link::factory()->create([
            'linkable_type' => LostPet::class,
            'linkable_id' => $lostPet->id,
        ]);

        $this->actingAs($owner)
            ->delete(route('pets.links.destroy', [$lostPet->petable, $link]))
            ->assertRedirect();

        $this->assertSoftDeleted('links', ['id' => $link->id]);
    }

    public function test_a_link_cannot_be_deleted_through_a_different_case(): void
    {
        $owner = $this->verifiedUser();
        $lostPet = $this->caseFor($owner);
        $otherCase = $this->caseFor($owner);

        $link = Link::factory()->create([
            'linkable_type' => LostPet::class,
            'linkable_id' => $otherCase->id,
        ]);

        $this->actingAs($owner)
            ->delete(route('pets.links.destroy', [$lostPet->petable, $link]))
            ->assertNotFound();

        $this->assertDatabaseHas('links', ['id' => $link->id, 'deleted_at' => null]);
    }

    public function test_only_published_links_show_on_the_public_page(): void
    {
        $owner = $this->verifiedUser();
        $lostPet = $this->caseFor($owner);

        $published = Link::factory()->create([
            'linkable_type' => LostPet::class,
            'linkable_id' => $lostPet->id,
        ]);
        $pending = Link::factory()->unverified()->create([
            'linkable_type' => LostPet::class,
            'linkable_id' => $lostPet->id,
            'url' => 'https://diario-local.example/nota',
        ]);

        $this->get(route('pet.profile', $lostPet->petable))
            ->assertOk()
            ->assertSee(route('links.out', $published))
            ->assertDontSee('diario-local.example');

        $this->actingAs($owner)
            ->get(route('pet.profile', $lostPet->petable))
            ->assertOk()
            ->assertSee('diario-local.example');

        $this->assertNotNull($pending->fresh());
    }

    public function test_ajax_add_answers_with_json(): void
    {
        $owner = $this->verifiedUser();
        $lostPet = $this->caseFor($owner);

        $this->actingAs($owner)
            ->postJson(route('pets.links.store', $lostPet->petable), ['url' => 'https://facebook.com/x'])
            ->assertOk()
            ->assertJson(['success' => true, 'published' => true]);

        $this->actingAs($owner)
            ->postJson(route('pets.links.store', $lostPet->petable), ['url' => 'https://diario-local.example/nota'])
            ->assertOk()
            ->assertJson(['success' => true, 'published' => false]);
    }

    public function test_ajax_add_returns_validation_errors_as_json(): void
    {
        $owner = $this->verifiedUser();
        $lostPet = $this->caseFor($owner);

        $this->actingAs($owner)
            ->postJson(route('pets.links.store', $lostPet->petable), ['url' => 'javascript:alert(1)'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('url');
    }

    public function test_ajax_add_reports_the_cap_as_json(): void
    {
        config(['links.max_per_post' => 1]);

        $owner = $this->verifiedUser();
        $lostPet = $this->caseFor($owner);

        Link::factory()->create([
            'linkable_type' => LostPet::class,
            'linkable_id' => $lostPet->id,
        ]);

        $this->actingAs($owner)
            ->postJson(route('pets.links.store', $lostPet->petable), ['url' => 'https://facebook.com/otro'])
            ->assertStatus(422)
            ->assertJson(['success' => false]);
    }

    public function test_ajax_delete_answers_with_json(): void
    {
        $owner = $this->verifiedUser();
        $lostPet = $this->caseFor($owner);
        $link = Link::factory()->create([
            'linkable_type' => LostPet::class,
            'linkable_id' => $lostPet->id,
        ]);

        $this->actingAs($owner)
            ->deleteJson(route('pets.links.destroy', [$lostPet->petable, $link]))
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertSoftDeleted('links', ['id' => $link->id]);
    }

    public function test_a_stranger_gets_a_json_403_over_ajax(): void
    {
        $lostPet = $this->caseFor($this->verifiedUser());
        $link = Link::factory()->create([
            'linkable_type' => LostPet::class,
            'linkable_id' => $lostPet->id,
        ]);

        $this->actingAs($this->verifiedUser())
            ->deleteJson(route('pets.links.destroy', [$lostPet->petable, $link]))
            ->assertForbidden();

        $this->assertDatabaseHas('links', ['id' => $link->id, 'deleted_at' => null]);
    }

    public function test_the_platform_icon_is_rendered_next_to_the_link(): void
    {
        $owner = $this->verifiedUser();
        $lostPet = $this->caseFor($owner);

        Link::factory()->create([
            'linkable_type' => LostPet::class,
            'linkable_id' => $lostPet->id,
            'url' => 'https://www.facebook.com/groups/123',
        ]);

        $this->get(route('pet.profile', $lostPet->petable))
            ->assertOk()
            ->assertSee('viewBox="0 0 50 50"', false);
    }

    public function test_repair_requires_the_system_permission(): void
    {
        $owner = $this->verifiedUser();
        $lostPet = $this->caseFor($owner);

        $this->post(route('pets.links.repair', $lostPet->petable))->assertRedirect(route('login'));

        $this->actingAs($owner)
            ->post(route('pets.links.repair', $lostPet->petable))
            ->assertForbidden();

        $staff = $this->verifiedUser();
        $staff->givePermissionTo('add links');

        $this->actingAs($staff)
            ->post(route('pets.links.repair', $lostPet->petable))
            ->assertForbidden();
    }

    public function test_root_repairs_the_links_of_a_case_over_ajax(): void
    {
        $lostPet = $this->caseFor($this->verifiedUser());

        $link = Link::factory()->create([
            'linkable_type' => LostPet::class,
            'linkable_id' => $lostPet->id,
            'url' => 'HTTP://M.Facebook.com/groups/123',
            'platform' => null,
            'status' => LinkStatus::UNVERIFIED,
            'visibility' => LinkVisibility::VISIBILITY_PRIVATE,
        ]);

        $root = $this->verifiedUser();
        $root->givePermissionTo('system');

        $this->actingAs($root)
            ->postJson(route('pets.links.repair', $lostPet->petable))
            ->assertOk()
            ->assertJson(['success' => true])
            ->assertJsonPath('changes.0.url', 'http://m.facebook.com/groups/123');

        $this->assertTrue($link->fresh()->isPublished());

        $this->assertDatabaseHas('activity_log', [
            'subject_type' => LostPet::class,
            'subject_id' => $lostPet->id,
            'description' => 'reparó los enlaces externos del aviso',
        ]);
    }

    public function test_repair_reports_a_case_without_links(): void
    {
        $lostPet = $this->caseFor($this->verifiedUser());

        $root = $this->verifiedUser();
        $root->givePermissionTo('system');

        $this->actingAs($root)
            ->postJson(route('pets.links.repair', $lostPet->petable))
            ->assertOk()
            ->assertJson(['success' => true, 'changes' => []]);
    }

    public function test_pet_without_a_post_returns_not_found(): void
    {
        $owner = $this->verifiedUser();
        $pet = Pet::factory()->create();

        $this->actingAs($owner)
            ->post(route('pets.links.store', $pet), ['url' => 'https://facebook.com/x'])
            ->assertForbidden();
    }
}
