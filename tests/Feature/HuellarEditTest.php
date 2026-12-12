<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\HuellarEditController;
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

#[CoversClass(HuellarEditController::class)]
class HuellarEditTest extends TestCase
{
    use DatabaseTransactions;

    private function createPetSetup(): array
    {
        $user = User::factory()->create();
        $contact = Contact::factory()->create();
        $location = Location::factory()->create();
        $pet = Pet::factory()->create([
            'name' => 'TestPet',
            'huellar_details' => ['breed' => 'Labrador', 'confidence' => 0.95],
        ]);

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

    public function test_admin_can_update_huellar_details_with_valid_json(): void
    {
        ['pet' => $pet] = $this->createPetSetup();
        $admin = $this->createAdminWithSystemPermission();

        $newData = ['breed' => 'Golden Retriever', 'confidence' => 0.99];

        $response = $this->actingAs($admin)->putJson(route('pet.huellar.update', $pet), [
            'huellar_details' => json_encode($newData),
        ]);

        $response->assertOk();
        $response->assertJson(['status' => 'success']);

        $pet->refresh();
        $this->assertEquals($newData, $pet->huellar_details);
    }

    public function test_invalid_json_returns_422(): void
    {
        ['pet' => $pet] = $this->createPetSetup();
        $admin = $this->createAdminWithSystemPermission();

        $response = $this->actingAs($admin)->putJson(route('pet.huellar.update', $pet), [
            'huellar_details' => '{invalid json}',
        ]);

        $response->assertStatus(422);
        $response->assertJson(['status' => 'error']);
    }

    public function test_regular_user_gets_403(): void
    {
        ['pet' => $pet] = $this->createPetSetup();
        $regularUser = User::factory()->create();

        $response = $this->actingAs($regularUser)->putJson(route('pet.huellar.update', $pet), [
            'huellar_details' => json_encode(['breed' => 'Poodle']),
        ]);

        $response->assertForbidden();
    }

    public function test_unauthenticated_user_gets_forbidden(): void
    {
        ['pet' => $pet] = $this->createPetSetup();

        $response = $this->putJson(route('pet.huellar.update', $pet), [
            'huellar_details' => json_encode(['breed' => 'Poodle']),
        ]);

        $response->assertForbidden();
    }

    public function test_activity_log_is_recorded(): void
    {
        ['pet' => $pet] = $this->createPetSetup();
        $admin = $this->createAdminWithSystemPermission();

        $this->actingAs($admin)->putJson(route('pet.huellar.update', $pet), [
            'huellar_details' => json_encode(['breed' => 'Beagle']),
        ]);

        $activity = Activity::where('subject_type', Pet::class)
            ->where('subject_id', $pet->id)
            ->where('causer_id', $admin->id)
            ->latest()
            ->first();

        $this->assertNotNull($activity);
        $this->assertEquals('Editó detalles de Huellar manualmente', $activity->description);
    }

    public function test_missing_huellar_details_returns_validation_error(): void
    {
        ['pet' => $pet] = $this->createPetSetup();
        $admin = $this->createAdminWithSystemPermission();

        $response = $this->actingAs($admin)->putJson(route('pet.huellar.update', $pet), []);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('huellar_details');
    }
}
