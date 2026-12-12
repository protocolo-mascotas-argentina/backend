<?php

namespace Tests\Feature;

use App\Http\Controllers\PetController;
use App\Models\Gathering;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\User;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(PetController::class)]
class GatheringLostPetTest extends TestCase
{
    use DatabaseTransactions;

    public function test_gathering_admin_can_assign_gathering_to_lost_pet(): void
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $gathering = Gathering::factory()->create(['created_by' => $admin->id]);
        $gathering->users()->attach($admin->id, ['role' => 'admin']);

        $lostPet = LostPet::factory()->create();

        $response = $this->actingAs($admin)->post(
            route('gatherings.lost-pets.attach', [$gathering->slug, $lostPet->id]),
            ['notes' => 'We will help find this pet']
        );

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('gathering_lost_pet', [
            'gathering_id' => $gathering->id,
            'lost_pet_id' => $lostPet->id,
            'assigned_by' => $admin->id,
            'status' => 'active',
        ]);
    }

    public function test_pet_owner_can_assign_gathering_to_their_lost_pet(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $gathering = Gathering::factory()->create(['created_by' => $admin->id]);

        $lostPet = LostPet::factory()->create(['user_id' => $owner->id]);

        $response = $this->actingAs($owner)->post(
            route('gatherings.lost-pets.attach', [$gathering->slug, $lostPet->id]),
            ['notes' => 'Please help me find my pet']
        );

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('gathering_lost_pet', [
            'gathering_id' => $gathering->id,
            'lost_pet_id' => $lostPet->id,
            'assigned_by' => $owner->id,
        ]);
    }

    public function test_unauthorized_user_cannot_assign_gathering_to_lost_pet(): void
    {
        $unauthorized = User::factory()->create(['email_verified_at' => now()]);
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $gathering = Gathering::factory()->create(['created_by' => $admin->id]);
        $gathering->users()->attach($admin->id, ['role' => 'admin']);

        $lostPet = LostPet::factory()->create();

        $response = $this->actingAs($unauthorized)->post(
            route('gatherings.lost-pets.attach', [$gathering->slug, $lostPet->id])
        );

        $response->assertStatus(403);
    }

    public function test_cannot_assign_same_gathering_twice(): void
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $gathering = Gathering::factory()->create(['created_by' => $admin->id]);
        $gathering->users()->attach($admin->id, ['role' => 'admin']);

        $lostPet = LostPet::factory()->create();

        // First assignment
        $this->actingAs($admin)->post(
            route('gatherings.lost-pets.attach', [$gathering->slug, $lostPet->id])
        );

        // Second assignment should fail
        $response = $this->actingAs($admin)->post(
            route('gatherings.lost-pets.attach', [$gathering->slug, $lostPet->id])
        );

        $response->assertRedirect();
        $response->assertSessionHas('error');
    }

    public function test_gathering_admin_can_remove_gathering_from_lost_pet(): void
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $gathering = Gathering::factory()->create(['created_by' => $admin->id]);
        $gathering->users()->attach($admin->id, ['role' => 'admin']);

        $lostPet = LostPet::factory()->create();
        $gathering->lostPets()->attach($lostPet->id, ['assigned_by' => $admin->id]);

        $response = $this->actingAs($admin)->delete(
            route('gatherings.lost-pets.detach', [$gathering->slug, $lostPet->id])
        );

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('gathering_lost_pet', [
            'gathering_id' => $gathering->id,
            'lost_pet_id' => $lostPet->id,
        ]);
    }

    public function test_pet_owner_can_remove_gathering_from_their_lost_pet(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $gathering = Gathering::factory()->create(['created_by' => $admin->id]);

        $lostPet = LostPet::factory()->create(['user_id' => $owner->id]);
        $gathering->lostPets()->attach($lostPet->id, ['assigned_by' => $admin->id]);

        $response = $this->actingAs($owner)->delete(
            route('gatherings.lost-pets.detach', [$gathering->slug, $lostPet->id])
        );

        $response->assertRedirect();
        $response->assertSessionHas('success');
    }

    public function test_gathering_admin_can_update_assignment_status(): void
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $gathering = Gathering::factory()->create(['created_by' => $admin->id]);
        $gathering->users()->attach($admin->id, ['role' => 'admin']);

        $lostPet = LostPet::factory()->create();
        $gathering->lostPets()->attach($lostPet->id, ['assigned_by' => $admin->id, 'status' => 'active']);

        $response = $this->actingAs($admin)->put(
            route('gatherings.lost-pets.update-status', [$gathering->slug, $lostPet->id]),
            [
                'status' => 'completed',
                'notes' => 'Pet was found!',
            ]
        );

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('gathering_lost_pet', [
            'gathering_id' => $gathering->id,
            'lost_pet_id' => $lostPet->id,
            'status' => 'completed',
            'notes' => 'Pet was found!',
        ]);
    }

    public function test_lost_pet_displays_assigned_gatherings(): void
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $gathering = Gathering::factory()->create(['created_by' => $admin->id, 'name' => 'Test Gathering']);

        $pet = Pet::factory()->create();
        $lostPet = LostPet::factory()->create(['petable_id' => $pet->id, 'petable_type' => get_class($pet)]);
        $gathering->lostPets()->attach($lostPet->id, ['assigned_by' => $admin->id, 'status' => 'active']);

        $response = $this->get(route('pet.profile', $pet));

        $response->assertStatus(200);
        $response->assertSee('Test Gathering');
        $response->assertSee('Agrupaciones de Apoyo');
    }

    public function test_gathering_displays_assigned_lost_pets(): void
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $gathering = Gathering::factory()->create(['created_by' => $admin->id]);

        $pet = Pet::factory()->create();
        $lostPet = LostPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => get_class($pet),
            'pet_name' => 'Fluffy',
        ]);
        $gathering->lostPets()->attach($lostPet->id, ['assigned_by' => $admin->id, 'status' => 'active']);

        $response = $this->get(route('gatherings.show', $gathering));

        $response->assertStatus(200);
        $response->assertSee('Fluffy');
        $response->assertSee('Casos que Seguimos');
    }

    public function test_active_gatherings_scope_only_returns_active_assignments(): void
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $gathering = Gathering::factory()->create(['created_by' => $admin->id]);

        $lostPet1 = LostPet::factory()->create();
        $lostPet2 = LostPet::factory()->create();
        $lostPet3 = LostPet::factory()->create();

        $gathering->lostPets()->attach($lostPet1->id, ['assigned_by' => $admin->id, 'status' => 'active']);
        $gathering->lostPets()->attach($lostPet2->id, ['assigned_by' => $admin->id, 'status' => 'completed']);
        $gathering->lostPets()->attach($lostPet3->id, ['assigned_by' => $admin->id, 'status' => 'withdrawn']);

        $activeLostPets = $gathering->activeLostPets;

        $this->assertCount(1, $activeLostPets);
        $this->assertEquals($lostPet1->id, $activeLostPets->first()->id);
    }

    public function test_available_lost_pets_lists_active_unassigned_lost_cases(): void
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $gathering = Gathering::factory()->create(['created_by' => $admin->id]);
        $gathering->users()->attach($admin->id, ['role' => 'admin']);

        $available = LostPet::factory()->create(['pet_name' => 'Disponible', 'status' => PostStatus::ACTIVE->value]);
        $assigned = LostPet::factory()->create(['pet_name' => 'YaAsignado', 'status' => PostStatus::ACTIVE->value]);
        LostPet::factory()->create(['pet_name' => 'Reencontrado', 'status' => PostStatus::REUNITED->value]);
        $gathering->lostPets()->attach($assigned->id, ['assigned_by' => $admin->id]);

        $this->actingAs($admin)
            ->get(route('gatherings.available-lost-pets', $gathering))
            ->assertOk()
            ->assertSee(route('gatherings.lost-pets.attach', [$gathering->slug, $available->id]), false)
            ->assertDontSee('YaAsignado')
            ->assertDontSee('Reencontrado');
    }
}
