<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\DeletePetController;
use App\Models\Contact;
use App\Models\FormSubmission;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(DeletePetController::class)]
class DeletePetControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Permission::create(['name' => 'manage posts']);
    }

    private function admin(): User
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->givePermissionTo('manage posts');

        return $admin;
    }

    private function lostPetWithRelations(): LostPet
    {
        $lostPet = LostPet::factory()->create();

        $lostPet->messages()->create(['name' => 'Reporte', 'body' => 'Lo vi ayer']);
        $lostPet->petable->comment('un comentario');
        FormSubmission::factory()->create([
            'reportable_type' => LostPet::class,
            'reportable_id' => $lostPet->id,
        ]);

        return $lostPet;
    }

    public function test_guest_cannot_open_confirmation(): void
    {
        $lostPet = LostPet::factory()->create();

        $this->get(route('admin.pets.destroy-confirm', $lostPet->petable))
            ->assertRedirect(route('login'));
    }

    public function test_user_without_permission_is_forbidden(): void
    {
        $lostPet = LostPet::factory()->create();
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)
            ->get(route('admin.pets.destroy-confirm', $lostPet->petable))
            ->assertForbidden();
    }

    public function test_admin_sees_confirmation_page(): void
    {
        $lostPet = LostPet::factory()->create();

        $this->actingAs($this->admin())
            ->get(route('admin.pets.destroy-confirm', $lostPet->petable))
            ->assertOk()
            ->assertSee('Eliminar mascota')
            ->assertSee('ELIMINAR');
    }

    public function test_wrong_confirmation_text_does_not_delete(): void
    {
        $lostPet = LostPet::factory()->create();
        $pet = $lostPet->petable;

        $this->actingAs($this->admin())
            ->delete(route('admin.pets.destroy', $pet), [
                'reason' => 'spam',
                'confirmation' => 'borrar',
            ])
            ->assertSessionHasErrors('confirmation');

        $this->assertDatabaseHas('pets', ['id' => $pet->id]);
        $this->assertDatabaseHas('lost_pets', ['id' => $lostPet->id]);
    }

    public function test_missing_reason_does_not_delete(): void
    {
        $lostPet = LostPet::factory()->create();
        $pet = $lostPet->petable;

        $this->actingAs($this->admin())
            ->delete(route('admin.pets.destroy', $pet), [
                'confirmation' => 'ELIMINAR',
            ])
            ->assertSessionHasErrors('reason');

        $this->assertDatabaseHas('pets', ['id' => $pet->id]);
    }

    public function test_admin_deletes_pet_and_all_related_content(): void
    {
        $lostPet = $this->lostPetWithRelations();
        $pet = $lostPet->petable;
        $contactId = $lostPet->contact_id;
        $locationId = $lostPet->location_id;

        $this->actingAs($this->admin())
            ->delete(route('admin.pets.destroy', $pet), [
                'reason' => 'Publicación duplicada',
                'confirmation' => 'ELIMINAR',
            ])
            ->assertRedirect(route('admin.pets.index'));

        $this->assertDatabaseMissing('pets', ['id' => $pet->id]);
        $this->assertDatabaseMissing('lost_pets', ['id' => $lostPet->id]);
        $this->assertDatabaseMissing('messages', [
            'messageable_type' => LostPet::class,
            'messageable_id' => $lostPet->id,
        ]);
        $this->assertDatabaseMissing('comments', [
            'commentable_type' => Pet::class,
            'commentable_id' => $pet->id,
        ]);
        $this->assertSoftDeleted('form_submissions', [
            'reportable_type' => LostPet::class,
            'reportable_id' => $lostPet->id,
        ]);
        $this->assertSoftDeleted('contacts', ['id' => $contactId]);
        $this->assertDatabaseMissing('locations', ['id' => $locationId]);
    }

    public function test_shared_contact_and_location_are_kept(): void
    {
        $contact = Contact::factory()->create();
        $location = Location::factory()->create();

        $target = LostPet::factory()->create([
            'contact_id' => $contact->id,
            'location_id' => $location->id,
        ]);
        LostPet::factory()->create([
            'contact_id' => $contact->id,
            'location_id' => $location->id,
        ]);

        $this->actingAs($this->admin())
            ->delete(route('admin.pets.destroy', $target->petable), [
                'reason' => 'duplicado',
                'confirmation' => 'ELIMINAR',
            ])
            ->assertRedirect(route('admin.pets.index'));

        $this->assertDatabaseHas('contacts', ['id' => $contact->id]);
        $this->assertDatabaseHas('locations', ['id' => $location->id]);
    }
}
