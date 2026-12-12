<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\EditPetSeoController;
use App\Models\Contact;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\User;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(EditPetSeoController::class)]
class EditPetSeoControllerTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * @param  array<string, mixed>  $lostPetAttributes
     */
    private function createLostPet(array $lostPetAttributes = []): Pet
    {
        $pet = Pet::factory()->create(['name' => 'SeoPet']);

        LostPet::factory()->create(array_merge([
            'contact_id' => Contact::factory(),
            'location_id' => Location::factory(),
            'petable_id' => $pet->id,
            'status' => PostStatus::ACTIVE->value,
            'seo_generated_at' => null,
            'seo_edited_at' => null,
        ], $lostPetAttributes));

        return $pet->refresh();
    }

    private function adminWithPermission(): User
    {
        Permission::findOrCreate('generate post seo');

        $admin = User::factory()->create();
        $admin->givePermissionTo('generate post seo');

        return $admin;
    }

    public function test_admin_can_correct_the_generated_copy(): void
    {
        $pet = $this->createLostPet([
            'seo_body' => "Características distintivas\nLleva collar.",
            'seo_generated_at' => now()->subDay(),
        ]);

        $response = $this->actingAs($this->adminWithPermission())
            ->putJson(route('pet.seo.update', $pet), [
                'seo_title' => 'Perro perdido en Palermo',
                'seo_description' => 'Buscamos a Fido en Palermo.',
                'seo_body' => "Características distintivas\nNo lleva collar.",
            ]);

        $response->assertOk()->assertJson(['status' => 'success']);

        $post = $pet->lostPet->fresh();

        $this->assertSame('Perro perdido en Palermo', $post->seo_title);
        $this->assertSame("Características distintivas\nNo lleva collar.", $post->seo_body);
        $this->assertNotNull($post->seo_edited_at);
        $this->assertTrue($post->hasEditedSeoContent());
    }

    public function test_editing_a_post_without_generated_copy_publishes_it(): void
    {
        $pet = $this->createLostPet();

        $this->actingAs($this->adminWithPermission())
            ->putJson(route('pet.seo.update', $pet), [
                'seo_body' => "Descripción\nUn perro mediano.",
            ])
            ->assertOk();

        $post = $pet->lostPet->fresh();

        $this->assertNotNull($post->seo_generated_at);
        $this->assertTrue($post->hasSeoContent());
    }

    public function test_blank_fields_are_stored_as_null(): void
    {
        $pet = $this->createLostPet([
            'seo_title' => 'Título viejo',
            'seo_generated_at' => now(),
        ]);

        $this->actingAs($this->adminWithPermission())
            ->putJson(route('pet.seo.update', $pet), ['seo_title' => '   '])
            ->assertOk();

        $this->assertNull($pet->lostPet->fresh()->seo_title);
    }

    public function test_overlong_copy_is_rejected(): void
    {
        $pet = $this->createLostPet();

        $this->actingAs($this->adminWithPermission())
            ->putJson(route('pet.seo.update', $pet), ['seo_title' => str_repeat('a', 61)])
            ->assertStatus(422)
            ->assertJsonValidationErrors('seo_title');

        $this->assertNull($pet->lostPet->fresh()->seo_edited_at);
    }

    public function test_user_without_permission_cannot_edit(): void
    {
        $pet = $this->createLostPet();

        $this->actingAs(User::factory()->create())
            ->putJson(route('pet.seo.update', $pet), ['seo_title' => 'Intento'])
            ->assertForbidden();

        $this->assertNull($pet->lostPet->fresh()->seo_edited_at);
    }
}
