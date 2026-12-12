<?php

namespace Tests\Feature\Admin;

use App\Models\Pet;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

#[CoversClass(\App\Http\Controllers\Admin\PetVerificationController::class)]
class PetVerificationControllerTest extends TestCase
{
    use DatabaseTransactions;

    public function test_index_displays_pets_without_coat_colors(): void
    {
        \Spatie\Permission\Models\Permission::firstOrCreate(['name' => 'view pet']);

        $user = User::factory()->create();
        $user->givePermissionTo('view pet');

        // Create a pet without coat colors
        $petWithoutColors = Pet::factory()->create([
            'coat_color_1' => null,
            'coat_color_2' => null,
            'coat_color_3' => null,
            'verified_at' => null,
        ]);

        // Create a pet with all colors (should not appear)
        $petWithColors = Pet::factory()->create([
            'coat_color_1' => '#000000',
            'coat_color_2' => '#FFFFFF',
            'coat_color_3' => '#808080',
            'verified_at' => null,
        ]);

        // Create a pet that has been verified (should not appear)
        $verifiedPet = Pet::factory()->create([
            'coat_color_1' => null,
            'verified_at' => now(),
        ]);

        $response = $this->actingAs($user)->get(route('admin.pets.verification.index'));

        $response->assertOk();
        $response->assertSee($petWithoutColors->id);
    }

    public function test_index_requires_authentication(): void
    {
        $response = $this->get(route('admin.pets.verification.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_edit_displays_pet_verification_form(): void
    {
        \Spatie\Permission\Models\Permission::firstOrCreate(['name' => 'edit pet']);

        $user = User::factory()->create();
        $user->givePermissionTo('edit pet');

        $pet = Pet::factory()->create([
            'name' => 'Test Pet',
            'coat_color_1' => '#000000',
            'coat_color_2' => null,
            'coat_color_3' => null,
        ]);

        $response = $this->actingAs($user)->get(route('admin.pets.verification.edit', $pet));

        $response->assertOk();
        $response->assertSee('Test Pet');
        $response->assertSee($pet->id);
        $response->assertViewHas('pet', $pet);
        $response->assertViewHas('coatColors');
        $response->assertViewHas('coatColorLabels');
    }

    public function test_edit_requires_authentication(): void
    {
        $pet = Pet::factory()->create();

        $response = $this->get(route('admin.pets.verification.edit', $pet));

        $response->assertRedirect(route('login'));
    }

    public function test_update_saves_coat_colors_and_sets_verified_at(): void
    {
        \Spatie\Permission\Models\Permission::firstOrCreate(['name' => 'edit pet']);

        $user = User::factory()->create();
        $user->givePermissionTo('edit pet');

        $pet = Pet::factory()->create([
            'coat_color_1' => null,
            'coat_color_2' => null,
            'coat_color_3' => null,
            'verified_at' => null,
        ]);

        $this->assertNull($pet->verified_at);

        $response = $this->actingAs($user)->postJson(
            route('admin.pets.verification.update', $pet),
            [
                'coat_color_1' => '#000000',
                'coat_color_2' => '#FFFFFF',
                'coat_color_3' => '#808080',
            ]
        );

        $response->assertOk();
        $response->assertJson([
            'status' => 'OK',
            'message' => 'Pet verified successfully',
        ]);

        $pet->refresh();

        $this->assertEquals('#000000', $pet->coat_color_1);
        $this->assertEquals('#FFFFFF', $pet->coat_color_2);
        $this->assertEquals('#808080', $pet->coat_color_3);
        $this->assertNotNull($pet->verified_at);
    }

    public function test_update_logs_activity(): void
    {
        \Spatie\Permission\Models\Permission::firstOrCreate(['name' => 'edit pet']);

        $user = User::factory()->create();
        $user->givePermissionTo('edit pet');

        $pet = Pet::factory()->create([
            'coat_color_1' => null,
            'coat_color_2' => null,
            'coat_color_3' => null,
        ]);

        $this->actingAs($user)->postJson(
            route('admin.pets.verification.update', $pet),
            [
                'coat_color_1' => '#000000',
                'coat_color_2' => '#FFFFFF',
                'coat_color_3' => '#808080',
            ]
        );

        $activity = Activity::where('subject_id', $pet->id)
            ->where('subject_type', Pet::class)
            ->where('causer_id', $user->id)
            ->latest()
            ->first();

        $this->assertNotNull($activity);
        $this->assertEquals('verificó y actualizó colores de pelaje', $activity->description);
        $this->assertEquals('verification', $activity->properties['type']);
        $this->assertArrayHasKey('changes', $activity->properties);
        $this->assertArrayHasKey('colors', $activity->properties);
    }

    public function test_update_validates_color_format(): void
    {
        \Spatie\Permission\Models\Permission::firstOrCreate(['name' => 'edit pet']);

        $user = User::factory()->create();
        $user->givePermissionTo('edit pet');

        $pet = Pet::factory()->create();

        $response = $this->actingAs($user)->postJson(
            route('admin.pets.verification.update', $pet),
            [
                'coat_color_1' => 'invalid',
                'coat_color_2' => '#FFF',
                'coat_color_3' => '#12345678',
            ]
        );

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['coat_color_1', 'coat_color_2', 'coat_color_3']);
    }

    public function test_update_allows_null_colors(): void
    {
        \Spatie\Permission\Models\Permission::firstOrCreate(['name' => 'edit pet']);

        $user = User::factory()->create();
        $user->givePermissionTo('edit pet');

        $pet = Pet::factory()->create([
            'coat_color_1' => '#000000',
            'coat_color_2' => '#FFFFFF',
            'coat_color_3' => '#808080',
        ]);

        $response = $this->actingAs($user)->postJson(
            route('admin.pets.verification.update', $pet),
            [
                'coat_color_1' => '#000000',
                'coat_color_2' => null,
                'coat_color_3' => null,
            ]
        );

        $response->assertOk();

        $pet->refresh();

        $this->assertEquals('#000000', $pet->coat_color_1);
        $this->assertNull($pet->coat_color_2);
        $this->assertNull($pet->coat_color_3);
    }

    public function test_update_requires_authentication(): void
    {
        $pet = Pet::factory()->create();

        $response = $this->postJson(
            route('admin.pets.verification.update', $pet),
            [
                'coat_color_1' => '#000000',
            ]
        );

        $response->assertUnauthorized();
    }

    public function test_index_shows_pets_with_partial_colors(): void
    {
        \Spatie\Permission\Models\Permission::firstOrCreate(['name' => 'view pet']);

        $user = User::factory()->create();
        $user->givePermissionTo('view pet');

        // Pet with only one color set
        $petPartialColors = Pet::factory()->create([
            'coat_color_1' => '#000000',
            'coat_color_2' => null,
            'coat_color_3' => null,
            'verified_at' => null,
        ]);

        $response = $this->actingAs($user)->get(route('admin.pets.verification.index'));

        $response->assertOk();
        $response->assertSee($petPartialColors->id);
    }
}
