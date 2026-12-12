<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\HuellarPatchController;
use App\Models\Contact;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\User;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(HuellarPatchController::class)]
class HuellarPatchTest extends TestCase
{
    use DatabaseTransactions;

    private function createPetSetup(array $petAttributes = []): array
    {
        $user = User::factory()->create();
        $contact = Contact::factory()->create();
        $location = Location::factory()->create();

        $pet = Pet::factory()->create(array_merge([
            'name' => 'PatchPet',
            'description' => '',
            'huellar_details' => [
                'natural_description' => 'Perro de tamaño mediano con collar rojo.',
            ],
        ], $petAttributes));

        $lostPet = LostPet::factory()->create([
            'user_id' => $user->id,
            'contact_id' => $contact->id,
            'location_id' => $location->id,
            'petable_id' => $pet->id,
            'status' => PostStatus::ACTIVE->value,
        ]);

        return compact('user', 'pet', 'lostPet');
    }

    private function createAdminWithSystemPermission(): User
    {
        Permission::findOrCreate('system');

        $admin = User::factory()->create();
        $admin->givePermissionTo('system');

        return $admin;
    }

    public function test_admin_can_apply_natural_description_patch_when_description_is_empty(): void
    {
        ['pet' => $pet] = $this->createPetSetup(['description' => '']);
        $admin = $this->createAdminWithSystemPermission();

        $response = $this->actingAs($admin)->postJson(route('pet.huellar.patch', $pet), [
            'patch' => 'natural_description_to_description',
        ]);

        $response->assertOk();
        $response->assertJson(['status' => 'applied']);

        $pet->refresh();
        $this->assertEquals('Perro de tamaño mediano con collar rojo.', $pet->description);
    }

    public function test_patch_is_skipped_when_description_already_exists(): void
    {
        ['pet' => $pet] = $this->createPetSetup(['description' => 'Descripción previa']);
        $admin = $this->createAdminWithSystemPermission();

        $response = $this->actingAs($admin)->postJson(route('pet.huellar.patch', $pet), [
            'patch' => 'natural_description_to_description',
        ]);

        $response->assertStatus(202);
        $response->assertJson(['status' => 'skipped']);

        $pet->refresh();
        $this->assertEquals('Descripción previa', $pet->description);
    }

    public function test_patch_is_skipped_when_huellar_natural_description_is_missing(): void
    {
        ['pet' => $pet] = $this->createPetSetup([
            'huellar_details' => ['breed' => 'Mestizo'],
            'description' => '',
        ]);
        $admin = $this->createAdminWithSystemPermission();

        $response = $this->actingAs($admin)->postJson(route('pet.huellar.patch', $pet), [
            'patch' => 'natural_description_to_description',
        ]);

        $response->assertStatus(202);
        $response->assertJson(['status' => 'skipped']);

        $pet->refresh();
        $this->assertSame('', $pet->description);
    }

    public function test_unknown_patch_returns_validation_error(): void
    {
        ['pet' => $pet] = $this->createPetSetup();
        $admin = $this->createAdminWithSystemPermission();

        $response = $this->actingAs($admin)->postJson(route('pet.huellar.patch', $pet), [
            'patch' => 'unknown_patch',
        ]);

        $response->assertStatus(422);
        $response->assertJson(['status' => 'error']);
    }

    public function test_physical_attributes_patch_fills_empty_fields_from_huellar(): void
    {
        ['pet' => $pet] = $this->createPetSetup([
            'size' => null,
            'colors' => null,
            'coat_color_1' => null,
            'coat_color_2' => null,
            'coat_color_3' => null,
            'eyes_color' => null,
            'coat_length' => null,
            'tail_length' => null,
            'collar' => null,
            'collar_color' => null,
            'collar_description' => null,
            'huellar_details' => [
                'size' => 3,
                'coat_colors' => ['black', 'white'],
                'eyes_color' => 'amber',
                'coat_length' => 2,
                'tail_length' => 'long',
                'collar' => 'Yes',
                'collar_color' => 'red',
                'collar_description' => 'Collar de cuero',
            ],
        ]);
        $admin = $this->createAdminWithSystemPermission();

        $response = $this->actingAs($admin)->postJson(route('pet.huellar.patch', $pet), [
            'patch' => 'physical_attributes_to_pet',
        ]);

        $response->assertOk();
        $response->assertJson(['status' => 'applied']);

        $pet->refresh();
        $this->assertEquals(3, $pet->size);
        $this->assertEquals('#000000', $pet->coat_color_1);
        $this->assertEquals('#FFFFFF', $pet->coat_color_2);
        $this->assertEquals('#000000|#FFFFFF', $pet->colors);
        $this->assertEquals(2, $pet->coat_length);
        $this->assertEquals(1, $pet->tail_length);
        $this->assertEquals('Y', $pet->collar);
        $this->assertEquals('Collar de cuero', $pet->collar_description);
    }

    public function test_physical_attributes_patch_does_not_overwrite_existing_fields(): void
    {
        ['pet' => $pet] = $this->createPetSetup([
            'size' => 5,
            'coat_color_1' => '#AAAAAA',
            'coat_color_2' => null,
            'coat_color_3' => null,
            'tail_length' => 0,
            'huellar_details' => [
                'size' => 2,
                'coat_colors' => ['black'],
                'tail_length' => 'long',
            ],
        ]);
        $admin = $this->createAdminWithSystemPermission();

        $this->actingAs($admin)->postJson(route('pet.huellar.patch', $pet), [
            'patch' => 'physical_attributes_to_pet',
        ]);

        $pet->refresh();
        $this->assertEquals(5, $pet->size);
        $this->assertEquals('#AAAAAA', $pet->coat_color_1);
        $this->assertEquals(0, $pet->tail_length);
    }

    public function test_physical_attributes_patch_reads_nested_huellar_data_key(): void
    {
        ['pet' => $pet] = $this->createPetSetup([
            'size' => null,
            'huellar_details' => [
                'data' => ['size' => 4],
            ],
        ]);
        $admin = $this->createAdminWithSystemPermission();

        $this->actingAs($admin)->postJson(route('pet.huellar.patch', $pet), [
            'patch' => 'physical_attributes_to_pet',
        ]);

        $pet->refresh();
        $this->assertEquals(4, $pet->size);
    }

    public function test_activity_log_is_recorded_when_patch_is_applied(): void
    {
        ['pet' => $pet] = $this->createPetSetup();
        $admin = $this->createAdminWithSystemPermission();

        $this->actingAs($admin)->postJson(route('pet.huellar.patch', $pet), [
            'patch' => 'natural_description_to_description',
        ]);

        $activity = Activity::where('subject_type', Pet::class)
            ->where('subject_id', $pet->id)
            ->where('causer_id', $admin->id)
            ->where('description', 'Aplicó parche de Huellar')
            ->latest()
            ->first();

        $this->assertNotNull($activity);
        $this->assertEquals('natural_description_to_description', $activity->properties['patch']);
        $this->assertEquals('applied', $activity->properties['result']);
    }
}
