<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\AdminContactsController;
use App\Models\Contact;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(AdminContactsController::class)]
class AdminContactsUpdateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Permission::firstOrCreate(['name' => 'view pet']);
        Permission::firstOrCreate(['name' => 'system']);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(Contact $contact, array $overrides = []): array
    {
        return array_merge([
            'firstname' => $contact->firstname,
            'lastname' => $contact->lastname,
            'gender' => $contact->gender,
            'birthdate' => $contact->birthdate?->format('Y-m-d'),
            'email' => $contact->email,
            'mobile' => $contact->mobile,
            'instagram' => $contact->instagram,
            'nin' => $contact->nin,
            'job' => $contact->job,
            'notes' => $contact->notes,
        ], $overrides);
    }

    private function adminUser(): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->givePermissionTo(['view pet', 'system']);

        return $user;
    }

    public function test_admin_can_update_name_phone_and_email(): void
    {
        $contact = Contact::factory()->create([
            'firstname' => 'Ana',
            'lastname' => 'Pérez',
            'email' => 'ana@example.com',
            'mobile' => '1155550000',
        ]);

        $this->actingAs($this->adminUser())
            ->put(route('admin.contacts.update', $contact), $this->payload($contact, [
                'firstname' => 'Anabel',
                'lastname' => 'Gómez',
                'email' => 'anabel@example.com',
                'mobile' => '1166661111',
            ]))
            ->assertRedirect(route('admin.contacts.edit', $contact))
            ->assertSessionHas('success');

        $contact->refresh();

        $this->assertSame('Anabel', $contact->firstname);
        $this->assertSame('Gómez', $contact->lastname);
        $this->assertSame('anabel@example.com', $contact->email);
        $this->assertSame('1166661111', $contact->mobile);
    }

    public function test_admin_can_set_a_normalized_instagram_handle(): void
    {
        $contact = Contact::factory()->create(['instagram' => null]);

        $this->actingAs($this->adminUser())
            ->put(route('admin.contacts.update', $contact), $this->payload($contact, [
                'instagram' => 'https://www.instagram.com/refugio.sur/',
            ]))
            ->assertRedirect(route('admin.contacts.edit', $contact));

        $this->assertSame('refugio.sur', $contact->refresh()->instagram);
    }

    public function test_contacts_can_be_searched_by_instagram_handle(): void
    {
        $contact = Contact::factory()->create(['instagram' => '@refugio.sur']);
        Contact::factory()->create(['instagram' => '@otro.refugio']);

        $this->actingAs($this->adminUser())
            ->get(route('admin.contacts.index', ['search' => 'refugio.sur']))
            ->assertOk()
            ->assertSee('https://instagram.com/refugio.sur')
            ->assertDontSee('https://instagram.com/otro.refugio');

        $this->assertSame('refugio.sur', $contact->refresh()->instagram);
    }

    public function test_update_records_before_and_after_values_in_activity_log(): void
    {
        $admin = $this->adminUser();
        $contact = Contact::factory()->create([
            'firstname' => 'Ana',
            'email' => 'ana@example.com',
            'mobile' => '1155550000',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.contacts.update', $contact), $this->payload($contact, [
                'email' => 'nuevo@example.com',
                'mobile' => '1166661111',
            ]));

        $activity = Activity::query()
            ->where('subject_type', Contact::class)
            ->where('subject_id', $contact->id)
            ->latest('id')
            ->first();

        $this->assertNotNull($activity);
        $this->assertSame($admin->id, $activity->causer_id);
        $this->assertStringContainsString('actualizó datos de contacto', $activity->description);
        $this->assertStringContainsString('email', $activity->description);
        $this->assertStringContainsString('teléfono', $activity->description);

        $changes = $activity->getProperty('changes');

        $this->assertEquals([
            'email' => ['old' => 'ana@example.com', 'new' => 'nuevo@example.com'],
            'mobile' => ['old' => '1155550000', 'new' => '1166661111'],
        ], $changes);
        $this->assertArrayNotHasKey('firstname', $changes);
    }

    public function test_clearing_a_field_is_logged_as_a_null_new_value(): void
    {
        $contact = Contact::factory()->create(['email' => 'ana@example.com']);

        $this->actingAs($this->adminUser())
            ->put(route('admin.contacts.update', $contact), $this->payload($contact, ['email' => null]));

        $activity = Activity::query()->latest('id')->first();

        $this->assertEquals(
            ['old' => 'ana@example.com', 'new' => null],
            $activity->getProperty('changes')['email']
        );
        $this->assertNull($contact->fresh()->email);
    }

    public function test_no_activity_is_logged_when_nothing_changes(): void
    {
        $contact = Contact::factory()->create();

        $this->actingAs($this->adminUser())
            ->put(route('admin.contacts.update', $contact), $this->payload($contact))
            ->assertRedirect(route('admin.contacts.edit', $contact));

        $this->assertDatabaseMissing('activity_log', [
            'subject_type' => Contact::class,
            'subject_id' => $contact->id,
        ]);
    }

    public function test_user_without_system_permission_cannot_update_contact(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->givePermissionTo('view pet');
        $contact = Contact::factory()->create(['email' => 'ana@example.com']);

        $this->actingAs($user)
            ->put(route('admin.contacts.update', $contact), $this->payload($contact, ['email' => 'otro@example.com']))
            ->assertForbidden();

        $this->assertSame('ana@example.com', $contact->fresh()->email);
    }

    public function test_guest_cannot_update_contact(): void
    {
        $contact = Contact::factory()->create();

        $this->put(route('admin.contacts.update', $contact), $this->payload($contact, ['firstname' => 'Hack']))
            ->assertRedirect();

        $this->assertNotSame('Hack', $contact->fresh()->firstname);
    }

    public function test_invalid_email_is_rejected_and_nothing_is_logged(): void
    {
        $contact = Contact::factory()->create(['email' => 'ana@example.com']);

        $this->actingAs($this->adminUser())
            ->put(route('admin.contacts.update', $contact), $this->payload($contact, ['email' => 'no-es-un-email']))
            ->assertSessionHasErrors('email');

        $this->assertSame('ana@example.com', $contact->fresh()->email);
        $this->assertDatabaseMissing('activity_log', [
            'subject_type' => Contact::class,
            'subject_id' => $contact->id,
        ]);
    }

    public function test_firstname_is_required(): void
    {
        $contact = Contact::factory()->create();

        $this->actingAs($this->adminUser())
            ->put(route('admin.contacts.update', $contact), $this->payload($contact, ['firstname' => '']))
            ->assertSessionHasErrors('firstname');
    }

    public function test_read_only_user_sees_the_form_without_a_save_button(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->givePermissionTo('view pet');
        $contact = Contact::factory()->create();

        $this->actingAs($user)
            ->get(route('admin.contacts.edit', $contact))
            ->assertOk()
            ->assertSee('Solo lectura')
            ->assertDontSee('Guardar cambios');
    }

    public function test_activity_page_shows_the_before_and_after_values(): void
    {
        Permission::firstOrCreate(['name' => 'view system activity']);

        $admin = $this->adminUser();
        $admin->givePermissionTo('view system activity');
        $contact = Contact::factory()->create(['mobile' => '1155550000']);

        $this->actingAs($admin)
            ->put(route('admin.contacts.update', $contact), $this->payload($contact, ['mobile' => '1166661111']));

        $this->actingAs($admin)
            ->get(route('admin.system.activity.index'))
            ->assertOk()
            ->assertSee('1155550000')
            ->assertSee('1166661111');
    }

    public function test_admin_sees_the_save_button(): void
    {
        $contact = Contact::factory()->create();

        $this->actingAs($this->adminUser())
            ->get(route('admin.contacts.edit', $contact))
            ->assertOk()
            ->assertSee('Guardar cambios')
            ->assertDontSee('Solo lectura');
    }
}
