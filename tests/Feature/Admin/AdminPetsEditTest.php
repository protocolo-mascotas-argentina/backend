<?php

namespace Tests\Feature\Admin;

use App\Http\Controllers\Admin\AdminPetsController;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\SeenPet;
use App\Models\User;
use App\Utils\Enums\Gender;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(AdminPetsController::class)]
class AdminPetsEditTest extends TestCase
{
    use DatabaseTransactions;

    private function createAdminUser(): User
    {
        Permission::firstOrCreate(['name' => 'edit pet']);

        $user = User::factory()->create();
        $user->givePermissionTo('edit pet');

        return $user;
    }

    public function test_edit_seen_pet_shows_unknown_gender_option(): void
    {
        $user = $this->createAdminUser();

        $pet = Pet::factory()->create(['gender' => Gender::UNDETERMINED->value]);
        SeenPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
        ]);

        $response = $this->actingAs($user)->get(route('admin.pets.edit', $pet));

        $response->assertOk();
        $response->assertSee('No sé');
        $response->assertViewHas('isSeenPet', true);
    }

    public function test_edit_lost_pet_does_not_show_unknown_gender_option(): void
    {
        $user = $this->createAdminUser();

        $pet = Pet::factory()->create(['gender' => Gender::MALE->value]);
        LostPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
        ]);

        $response = $this->actingAs($user)->get(route('admin.pets.edit', $pet));

        $response->assertOk();
        $response->assertViewHas('isSeenPet', false);
        $response->assertDontSee(Gender::UNDETERMINED->value.'" selected>No sé');
    }

    public function test_seen_pet_can_be_updated_with_undetermined_gender(): void
    {
        $user = $this->createAdminUser();

        $pet = Pet::factory()->create(['gender' => Gender::MALE->value]);
        SeenPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
        ]);

        $response = $this->actingAs($user)->post(route('admin.pets.update', $pet), [
            'breed_id' => $pet->breed_id,
            'is_pure_bred' => $pet->is_pure_bred ? 'Y' : 'N',
            'coat_color_1' => '#111111',
            'coat_color_2' => '#222222',
            'coat_color_3' => '#333333',
            'eyes_color' => '#444444',
            'size' => $pet->size,
            'coat_length' => $pet->coat_length,
            'tail_length' => $pet->tail_length,
            'breed' => $pet->breed,
            'description' => $pet->description,
            'date_of_birth' => $pet->date_of_birth->format('Y-m-d'),
            'gender' => Gender::UNDETERMINED->value,
            'neutered' => 'U',
            'collar' => 'N',
            'idtag' => 'N',
        ]);

        $response->assertOk();
        $response->assertJson(['status' => 'OK']);
        $this->assertDatabaseHas('pets', [
            'id' => $pet->id,
            'gender' => Gender::UNDETERMINED->value,
        ]);
    }

    public function test_lost_pet_cannot_be_updated_with_undetermined_gender(): void
    {
        $user = $this->createAdminUser();

        $pet = Pet::factory()->create(['gender' => Gender::MALE->value]);
        LostPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
        ]);

        $response = $this->actingAs($user)->post(route('admin.pets.update', $pet), [
            'breed_id' => $pet->breed_id,
            'is_pure_bred' => $pet->is_pure_bred ? 'Y' : 'N',
            'coat_color_1' => '#111111',
            'coat_color_2' => '#222222',
            'coat_color_3' => '#333333',
            'eyes_color' => '#444444',
            'size' => $pet->size,
            'coat_length' => $pet->coat_length,
            'tail_length' => $pet->tail_length,
            'breed' => $pet->breed,
            'description' => $pet->description,
            'date_of_birth' => $pet->date_of_birth->format('Y-m-d'),
            'gender' => Gender::UNDETERMINED->value,
            'neutered' => 'U',
            'collar' => 'N',
            'idtag' => 'N',
        ]);

        $response->assertSessionHasErrors('gender');
    }
}
