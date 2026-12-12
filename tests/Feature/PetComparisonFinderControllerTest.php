<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\PetComparisonFinderController;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\PetComparison;
use App\Models\SeenPet;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(PetComparisonFinderController::class)]
class PetComparisonFinderControllerTest extends TestCase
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

    public function test_guest_is_redirected(): void
    {
        $this->get(route('admin.comparisons.find.index'))
            ->assertRedirect(route('login'));
    }

    public function test_user_without_permission_is_forbidden(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)
            ->get(route('admin.comparisons.find.index'))
            ->assertForbidden();
    }

    public function test_index_renders_form(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.comparisons.find.index'))
            ->assertOk()
            ->assertSee('Buscar Comparativa');
    }

    public function test_find_shows_confirmation_when_no_comparison_exists(): void
    {
        $lost = LostPet::factory()->create(['species' => 'dog']);
        $found = FoundPet::factory()->create(['species' => 'dog']);

        $this->actingAs($this->admin())
            ->get(route('admin.comparisons.find.result', [
                'mmn1' => $lost->petable_id,
                'mmn2' => $found->petable_id,
            ]))
            ->assertOk()
            ->assertSee('No existe comparativa');
    }

    public function test_find_redirects_to_existing_comparison(): void
    {
        $lost = LostPet::factory()->create();
        $found = FoundPet::factory()->create();

        $comparison = PetComparison::create([
            'lost_pet_id' => $lost->id,
            'found_pet_id' => $found->id,
            'score' => 100,
            'match' => 90,
            'version' => 1,
            'distance' => 5,
        ]);

        $this->actingAs($this->admin())
            ->get(route('admin.comparisons.find.result', [
                'mmn1' => $lost->petable_id,
                'mmn2' => $found->petable_id,
            ]))
            ->assertRedirect(route('pet.matches.show', $comparison));
    }

    public function test_find_rejects_invalid_pairing(): void
    {
        $lostA = LostPet::factory()->create();
        $lostB = LostPet::factory()->create();

        $this->actingAs($this->admin())
            ->get(route('admin.comparisons.find.result', [
                'mmn1' => $lostA->petable_id,
                'mmn2' => $lostB->petable_id,
            ]))
            ->assertRedirect()
            ->assertSessionHasErrors('mmn1');
    }

    public function test_trigger_creates_comparison_for_lost_and_found(): void
    {
        $lost = LostPet::factory()->create(['species' => 'dog']);
        $found = FoundPet::factory()->create(['species' => 'dog']);

        $this->actingAs($this->admin())
            ->post(route('admin.comparisons.trigger'), [
                'mmn1' => $lost->petable_id,
                'mmn2' => $found->petable_id,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('pet_comparisons', [
            'lost_pet_id' => $lost->id,
            'found_pet_id' => $found->id,
        ]);
    }

    public function test_trigger_creates_sightseeing_for_lost_and_seen(): void
    {
        $lost = LostPet::factory()->create(['species' => 'dog']);
        $seen = SeenPet::factory()->create(['species' => 'dog']);

        $this->actingAs($this->admin())
            ->post(route('admin.comparisons.trigger'), [
                'mmn1' => $lost->petable_id,
                'mmn2' => $seen->petable_id,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('pet_sightseeings', [
            'lost_pet_id' => $lost->id,
            'seen_pet_id' => $seen->id,
        ]);
    }

    public function test_trigger_is_order_independent(): void
    {
        $lost = LostPet::factory()->create(['species' => 'dog']);
        $found = FoundPet::factory()->create(['species' => 'dog']);

        $this->actingAs($this->admin())
            ->post(route('admin.comparisons.trigger'), [
                'mmn1' => $found->petable_id,
                'mmn2' => $lost->petable_id,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('pet_comparisons', [
            'lost_pet_id' => $lost->id,
            'found_pet_id' => $found->id,
        ]);
    }

    public function test_trigger_rejects_same_mmn(): void
    {
        $lost = LostPet::factory()->create();

        $this->actingAs($this->admin())
            ->post(route('admin.comparisons.trigger'), [
                'mmn1' => $lost->petable_id,
                'mmn2' => $lost->petable_id,
            ])
            ->assertSessionHasErrors('mmn1');
    }
}
