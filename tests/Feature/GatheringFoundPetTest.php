<?php

namespace Tests\Feature;

use App\Actions\DeletePetPost;
use App\Http\Controllers\GatheringFoundPetController;
use App\Models\FoundPet;
use App\Models\Gathering;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\User;
use App\Services\Gatherings\GatheringCaseAssignments;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Js;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(GatheringFoundPetController::class)]
#[CoversClass(GatheringCaseAssignments::class)]
class GatheringFoundPetTest extends TestCase
{
    use DatabaseTransactions;

    private function gatheringWithAdmin(array $attributes = []): array
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $gathering = Gathering::factory()->create(['created_by' => $admin->id, ...$attributes]);
        $gathering->users()->attach($admin->id, ['role' => 'admin']);

        return [$gathering, $admin];
    }

    private function foundCase(array $attributes = []): FoundPet
    {
        $pet = Pet::factory()->create(['name' => '']);

        return FoundPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'status' => PostStatus::ACTIVE->value,
            ...$attributes,
        ]);
    }

    public function test_gathering_admin_can_assign_gathering_to_found_pet(): void
    {
        [$gathering, $admin] = $this->gatheringWithAdmin();
        $foundPet = $this->foundCase();

        $this->actingAs($admin)
            ->post(route('gatherings.found-pets.attach', [$gathering->slug, $foundPet->id]), ['notes' => 'Lo compartimos'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('found_pet_gathering', [
            'gathering_id' => $gathering->id,
            'found_pet_id' => $foundPet->id,
            'assigned_by' => $admin->id,
            'status' => 'active',
            'notes' => 'Lo compartimos',
        ]);
    }

    public function test_family_running_the_found_post_can_ask_a_gathering_for_help_as_json(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        [$gathering] = $this->gatheringWithAdmin();
        $foundPet = $this->foundCase(['user_id' => $owner->id]);

        $this->actingAs($owner)
            ->postJson(route('gatherings.found-pets.attach', [$gathering->slug, $foundPet->id]), ['notes' => null])
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertTrue($foundPet->gatherings()->whereKey($gathering->id)->exists());
    }

    public function test_stranger_cannot_assign_a_gathering_to_a_found_pet(): void
    {
        [$gathering] = $this->gatheringWithAdmin();
        $foundPet = $this->foundCase();

        $this->actingAs(User::factory()->create(['email_verified_at' => now()]))
            ->post(route('gatherings.found-pets.attach', [$gathering->slug, $foundPet->id]))
            ->assertForbidden();

        $this->assertDatabaseMissing('found_pet_gathering', ['found_pet_id' => $foundPet->id]);
    }

    public function test_guest_is_sent_to_login(): void
    {
        [$gathering] = $this->gatheringWithAdmin();
        $foundPet = $this->foundCase();

        $this->post(route('gatherings.found-pets.attach', [$gathering->slug, $foundPet->id]))
            ->assertRedirect(route('login'));
    }

    public function test_cannot_assign_the_same_gathering_twice(): void
    {
        [$gathering, $admin] = $this->gatheringWithAdmin();
        $foundPet = $this->foundCase();
        $gathering->foundPets()->attach($foundPet->id, ['assigned_by' => $admin->id]);

        $this->actingAs($admin)
            ->postJson(route('gatherings.found-pets.attach', [$gathering->slug, $foundPet->id]))
            ->assertUnprocessable()
            ->assertJson(['success' => false]);

        $this->assertSame(1, $foundPet->gatherings()->count());
    }

    public function test_assigning_a_found_case_never_touches_a_lost_case_with_the_same_id(): void
    {
        [$gathering, $admin] = $this->gatheringWithAdmin();
        $foundPet = $this->foundCase();

        $this->actingAs($admin)
            ->post(route('gatherings.found-pets.attach', [$gathering->slug, $foundPet->id]));

        $this->assertDatabaseMissing('gathering_lost_pet', ['gathering_id' => $gathering->id]);
        $this->assertCount(0, $gathering->lostPets);
        $this->assertCount(1, $gathering->foundPets);
    }

    public function test_gathering_admin_can_remove_gathering_from_found_pet(): void
    {
        [$gathering, $admin] = $this->gatheringWithAdmin();
        $foundPet = $this->foundCase();
        $gathering->foundPets()->attach($foundPet->id, ['assigned_by' => $admin->id]);

        $this->actingAs($admin)
            ->delete(route('gatherings.found-pets.detach', [$gathering->slug, $foundPet->id]))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('found_pet_gathering', ['found_pet_id' => $foundPet->id]);
    }

    public function test_stranger_cannot_remove_a_gathering_from_a_found_pet(): void
    {
        [$gathering, $admin] = $this->gatheringWithAdmin();
        $foundPet = $this->foundCase();
        $gathering->foundPets()->attach($foundPet->id, ['assigned_by' => $admin->id]);

        $this->actingAs(User::factory()->create(['email_verified_at' => now()]))
            ->delete(route('gatherings.found-pets.detach', [$gathering->slug, $foundPet->id]))
            ->assertForbidden();

        $this->assertDatabaseHas('found_pet_gathering', ['found_pet_id' => $foundPet->id]);
    }

    public function test_gathering_admin_can_update_a_found_case_status(): void
    {
        [$gathering, $admin] = $this->gatheringWithAdmin();
        $foundPet = $this->foundCase();
        $gathering->foundPets()->attach($foundPet->id, ['assigned_by' => $admin->id, 'status' => 'active']);

        $this->actingAs($admin)
            ->put(route('gatherings.found-pets.update-status', [$gathering->slug, $foundPet->id]), [
                'status' => 'completed',
                'notes' => 'Volvió con su familia',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('found_pet_gathering', [
            'found_pet_id' => $foundPet->id,
            'status' => 'completed',
            'notes' => 'Volvió con su familia',
        ]);
    }

    public function test_status_update_rejects_unknown_status(): void
    {
        [$gathering, $admin] = $this->gatheringWithAdmin();
        $foundPet = $this->foundCase();
        $gathering->foundPets()->attach($foundPet->id, ['assigned_by' => $admin->id, 'status' => 'active']);

        $this->actingAs($admin)
            ->put(route('gatherings.found-pets.update-status', [$gathering->slug, $foundPet->id]), ['status' => 'archived'])
            ->assertSessionHasErrors('status');

        $this->assertDatabaseHas('found_pet_gathering', ['found_pet_id' => $foundPet->id, 'status' => 'active']);
    }

    public function test_stranger_cannot_update_a_found_case_status(): void
    {
        [$gathering, $admin] = $this->gatheringWithAdmin();
        $foundPet = $this->foundCase();
        $gathering->foundPets()->attach($foundPet->id, ['assigned_by' => $admin->id, 'status' => 'active']);

        $this->actingAs(User::factory()->create(['email_verified_at' => now()]))
            ->put(route('gatherings.found-pets.update-status', [$gathering->slug, $foundPet->id]), ['status' => 'completed'])
            ->assertForbidden();
    }

    public function test_found_pet_profile_shows_its_active_gatherings(): void
    {
        [$gathering, $admin] = $this->gatheringWithAdmin(['name' => 'Patitas del Sur']);
        $foundPet = $this->foundCase();
        $gathering->foundPets()->attach($foundPet->id, ['assigned_by' => $admin->id, 'status' => 'active']);

        $this->get(route('pet.profile', $foundPet->petable))
            ->assertOk()
            ->assertSee('Patitas del Sur')
            ->assertSee('Agrupaciones de Apoyo');
    }

    public function test_found_pet_owner_sees_the_selector_pointing_to_the_found_route(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $foundPet = $this->foundCase(['user_id' => $owner->id]);

        $this->actingAs($owner)
            ->get(route('pet.profile', $foundPet->petable))
            ->assertOk()
            ->assertSee('Agregar agrupación')
            ->assertSee('¿Necesitás ayuda para encontrar a su familia?')
            ->assertSee(Js::from(route('gatherings.found-pets.attach', ['gathering' => '__SLUG__', 'foundPet' => $foundPet->id]))->toHtml(), false);
    }

    public function test_gathering_admin_sees_the_volunteer_card_on_a_found_case(): void
    {
        [, $admin] = $this->gatheringWithAdmin();
        $foundPet = $this->foundCase();

        $this->actingAs($admin)
            ->get(route('pet.profile', $foundPet->petable))
            ->assertOk()
            ->assertSee('data-nav="Ofrecer ayuda"', false)
            ->assertSee(Js::from(route('gatherings.found-pets.attach', ['gathering' => '__SLUG__', 'foundPet' => $foundPet->id]))->toHtml(), false);
    }

    public function test_gathering_page_lists_followed_found_cases(): void
    {
        $gathering = Gathering::factory()->create();
        $foundPet = $this->foundCase(['pet_name' => 'Manchita']);
        $gathering->foundPets()->attach($foundPet->id, ['status' => 'active']);

        $this->get(route('gatherings.show', $gathering))
            ->assertOk()
            ->assertSee('Casos que Seguimos (1)')
            ->assertSee('Manchita');
    }

    public function test_available_found_pets_lists_only_unassigned_active_found_cases(): void
    {
        [$gathering, $admin] = $this->gatheringWithAdmin();
        $available = $this->foundCase(['pet_name' => 'Disponible']);
        $assigned = $this->foundCase(['pet_name' => 'YaAsignado']);
        $this->foundCase(['pet_name' => 'Cerrado', 'status' => PostStatus::REUNITED->value]);
        $gathering->foundPets()->attach($assigned->id, ['assigned_by' => $admin->id]);

        $this->actingAs($admin)
            ->get(route('gatherings.available-found-pets', $gathering))
            ->assertOk()
            ->assertSee('Disponible')
            ->assertSee($available->gatheringRoute('attach', $gathering->slug), false)
            ->assertDontSee('YaAsignado')
            ->assertDontSee('Cerrado');
    }

    public function test_available_found_pets_is_only_for_gathering_admins(): void
    {
        [$gathering] = $this->gatheringWithAdmin();

        $this->actingAs(User::factory()->create(['email_verified_at' => now()]))
            ->get(route('gatherings.available-found-pets', $gathering))
            ->assertForbidden();
    }

    public function test_dashboard_lists_lost_and_found_cases_and_counts_both(): void
    {
        [$gathering, $admin] = $this->gatheringWithAdmin();
        $foundPet = $this->foundCase(['pet_name' => 'Manchita']);
        $lostPet = LostPet::factory()->create(['pet_name' => 'Firulais']);
        $gathering->foundPets()->attach($foundPet->id, ['assigned_by' => $admin->id, 'status' => 'active']);
        $gathering->lostPets()->attach($lostPet->id, ['assigned_by' => $admin->id, 'status' => 'completed']);

        $response = $this->actingAs($admin)->get(route('gatherings.dashboard', $gathering));

        $response->assertOk()
            ->assertSee('Manchita')
            ->assertSee('Firulais')
            ->assertSee(Js::from($foundPet->gatheringRoute('update-status', $gathering->slug))->toHtml(), false)
            ->assertViewHas('stats', fn (array $stats): bool => $stats['total_cases'] === 2
                && $stats['active_cases'] === 1
                && $stats['completed_cases'] === 1);
    }

    public function test_deleting_a_found_post_drops_its_gathering_assignments(): void
    {
        [$gathering, $admin] = $this->gatheringWithAdmin();
        $foundPet = $this->foundCase();
        $gathering->foundPets()->attach($foundPet->id, ['assigned_by' => $admin->id]);

        app(DeletePetPost::class)->execute($foundPet->petable);

        $this->assertDatabaseMissing('found_pet_gathering', ['found_pet_id' => $foundPet->id]);
    }
}
