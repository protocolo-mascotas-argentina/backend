<?php

namespace Tests\Feature\Admin;

use App\Http\Controllers\Admin\AdminContactsController;
use App\Models\Contact;
use App\Models\LostPet;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

#[CoversClass(AdminContactsController::class)]
class AdminContactsControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::findOrCreate('view pet');
        Permission::findOrCreate('system');
        Role::findOrCreate('moderator')->givePermissionTo('view pet');
        Role::findOrCreate('admin')->givePermissionTo('view pet', 'system');
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('admin.contacts.index'))->assertRedirect(route('login'));
    }

    public function test_a_user_without_the_permission_is_forbidden(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.contacts.index'))
            ->assertForbidden();
    }

    public function test_the_index_lists_contacts_with_their_counters(): void
    {
        $contact = Contact::factory()->create(['firstname' => 'Marisa']);

        $response = $this->actingAs($this->moderator())->get(route('admin.contacts.index'));

        $response->assertOk();
        $response->assertViewIs('admin.contacts.index');
        $response->assertSee('Marisa');
        $this->assertSame(1, $response->viewData('stats')['total']);
    }

    public function test_the_index_counts_posts_without_loading_them(): void
    {
        $contact = Contact::factory()->create();
        LostPet::factory()->count(2)->create(['contact_id' => $contact->id]);

        $listed = $this->actingAs($this->moderator())
            ->get(route('admin.contacts.index'))
            ->assertOk()
            ->viewData('contacts')
            ->firstWhere('id', $contact->id);

        $this->assertSame(2, $listed->lost_pets_count);
        $this->assertSame(0, $listed->found_pets_count);
        $this->assertFalse($listed->relationLoaded('lostPets'));
    }

    public function test_the_index_searches_by_email(): void
    {
        $wanted = Contact::factory()->create(['email' => 'buscada@example.com']);
        $other = Contact::factory()->create(['email' => 'otra@example.com']);

        $ids = $this->actingAs($this->moderator())
            ->get(route('admin.contacts.index', ['search' => 'buscada@']))
            ->assertOk()
            ->viewData('contacts')
            ->pluck('id')
            ->all();

        $this->assertContains($wanted->id, $ids);
        $this->assertNotContains($other->id, $ids);
    }

    public function test_the_index_filters_the_bounced_ones(): void
    {
        $bounced = Contact::factory()->create(['email_bounced_at' => now()]);
        $fine = Contact::factory()->create();

        $ids = $this->actingAs($this->moderator())
            ->get(route('admin.contacts.index', ['bounced' => 1]))
            ->assertOk()
            ->viewData('contacts')
            ->pluck('id')
            ->all();

        $this->assertContains($bounced->id, $ids);
        $this->assertNotContains($fine->id, $ids);
    }

    public function test_the_index_falls_back_to_safe_sorting_and_paging(): void
    {
        $response = $this->actingAs($this->moderator())->get(route('admin.contacts.index', [
            'sort' => 'notes',
            'dir' => 'sideways',
            'per_page' => 7,
        ]));

        $response->assertOk();
        $this->assertSame('fecha', $response->viewData('sort'));
        $this->assertSame('desc', $response->viewData('direction'));
        $this->assertSame(20, $response->viewData('perPage'));
    }

    public function test_the_edit_screen_renders_a_contact_whose_email_bounced(): void
    {
        $contact = Contact::factory()->create(['email_bounced_at' => '2026-01-02 03:04:05']);

        $response = $this->actingAs($this->moderator())->get(route('admin.contacts.edit', $contact));

        $response->assertOk();
        $this->assertSame('02/01/2026 03:04', $response->viewData('bouncedAt'));
        $response->assertSee('02/01/2026 03:04');
    }

    public function test_the_edit_screen_has_no_bounce_notice_for_a_healthy_contact(): void
    {
        $contact = Contact::factory()->create();

        $response = $this->actingAs($this->moderator())->get(route('admin.contacts.edit', $contact));

        $response->assertOk();
        $this->assertNull($response->viewData('bouncedAt'));
    }

    public function test_updating_requires_the_system_permission(): void
    {
        $contact = Contact::factory()->create();

        $this->actingAs($this->moderator())
            ->put(route('admin.contacts.update', $contact), [
                'firstname' => 'Nueva',
                'gender' => 'F',
            ])
            ->assertForbidden();
    }

    public function test_an_admin_updates_the_contact(): void
    {
        $contact = Contact::factory()->create(['firstname' => 'Vieja']);

        $this->actingAs($this->admin())
            ->put(route('admin.contacts.update', $contact), [
                'firstname' => 'Nueva',
                'gender' => 'F',
            ])
            ->assertRedirect(route('admin.contacts.edit', $contact))
            ->assertSessionHas('success');

        $this->assertSame('Nueva', $contact->fresh()->firstname);
    }

    private function moderator(): User
    {
        $user = User::factory()->create();
        $user->assignRole('moderator');

        return $user;
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->assignRole('admin');

        return $user;
    }
}
