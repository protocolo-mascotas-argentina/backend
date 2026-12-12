<?php

namespace Tests\Feature\Admin;

use App\Http\Controllers\Admin\AdminSightseeingsController;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\PetSightseeing;
use App\Models\SeenPet;
use App\Models\User;
use App\Settings\MatchingSettings;
use App\Utils\Enums\Gender;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Species;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(AdminSightseeingsController::class)]
class AdminSightseeingsControllerTest extends TestCase
{
    use DatabaseTransactions;

    private function createVerifiedUser(): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->givePermissionTo(Permission::firstOrCreate(['name' => 'view form submissions']));

        return $user;
    }

    public function test_a_user_without_the_permission_cannot_browse_the_engine(): void
    {
        $this->actingAs(User::factory()->create(['email_verified_at' => now()]))
            ->get(route('admin.sightseeings.index'))
            ->assertForbidden();
    }

    private function createSightseeing(array $attributes = []): PetSightseeing
    {
        $location = Location::factory()->create(['lat' => -34.55, 'lng' => -58.40]);
        $pet1 = Pet::factory()->create(['species' => Species::DOG->value, 'gender' => Gender::MALE->value]);
        $pet2 = Pet::factory()->create(['species' => Species::DOG->value, 'gender' => Gender::MALE->value]);

        $lostPet = LostPet::factory()->create([
            'species' => Species::DOG->value,
            'gender' => Gender::MALE->value,
            'lost_at' => now()->subDays(5),
            'status' => PostStatus::ACTIVE->value,
            'location_id' => $location->id,
            'petable_id' => $pet1->id,
            'petable_type' => Pet::class,
        ]);

        $seenPet = SeenPet::factory()->create([
            'species' => Species::DOG->value,
            'gender' => Gender::MALE->value,
            'seen_at' => now()->subDays(2),
            'status' => PostStatus::ACTIVE->value,
            'location_id' => $location->id,
            'petable_id' => $pet2->id,
            'petable_type' => Pet::class,
        ]);

        return PetSightseeing::create(array_merge([
            'lost_pet_id' => $lostPet->id,
            'seen_pet_id' => $seenPet->id,
            'score' => 350,
            'match' => 76,
            'version' => 6,
            'distance' => 15,
            'votes_balance' => 0,
        ], $attributes));
    }

    public function test_guest_cannot_access_sightseeings_index(): void
    {
        $response = $this->get(route('admin.sightseeings.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_unverified_user_cannot_access_sightseeings_index(): void
    {
        $user = User::factory()->create(['email_verified_at' => null]);

        $response = $this->actingAs($user)->get(route('admin.sightseeings.index'));

        $response->assertRedirect();
    }

    public function test_verified_user_can_access_sightseeings_index(): void
    {
        $user = $this->createVerifiedUser();

        $response = $this->actingAs($user)->get(route('admin.sightseeings.index'));

        $response->assertOk();
        $response->assertViewIs('admin.sightseeings.index');
        $response->assertViewHas(['items', 'stats', 'type', 'filter']);
    }

    public function test_index_defaults_to_sightseeings_type(): void
    {
        $user = $this->createVerifiedUser();

        $response = $this->actingAs($user)->get(route('admin.sightseeings.index'));

        $response->assertOk();
        $response->assertViewHas('type', 'sightseeings');
    }

    public function test_index_can_switch_to_comparisons_type(): void
    {
        $user = $this->createVerifiedUser();

        $response = $this->actingAs($user)->get(route('admin.sightseeings.index', ['type' => 'comparisons']));

        $response->assertOk();
        $response->assertViewHas('type', 'comparisons');
    }

    public function test_index_displays_sightseeings(): void
    {
        $user = $this->createVerifiedUser();
        $this->createSightseeing();

        $response = $this->actingAs($user)->get(route('admin.sightseeings.index'));

        $response->assertOk();
        $response->assertSee('76%');
    }

    public function test_the_engine_finds_a_pair_by_its_own_reference(): void
    {
        $user = $this->createVerifiedUser();
        $wanted = $this->createSightseeing();
        $other = $this->createSightseeing();

        $response = $this->actingAs($user)
            ->get(route('admin.sightseeings.index', ['ref' => $wanted->referenceCompact()]));

        $response->assertOk();
        $response->assertSee($wanted->reference());
        $response->assertDontSee($other->reference());
    }

    public function test_the_engine_finds_a_pair_by_one_of_its_pets(): void
    {
        $user = $this->createVerifiedUser();
        $wanted = $this->createSightseeing();
        $other = $this->createSightseeing();
        $pet = $wanted->seenPet->petable;

        $response = $this->actingAs($user)
            ->get(route('admin.sightseeings.index', ['ref' => $pet->reference()]));

        $response->assertOk();
        $response->assertSee($wanted->reference());
        $response->assertDontSee($other->reference());
    }

    public function test_a_comparison_reference_moves_the_console_to_the_comparisons_queue(): void
    {
        $user = $this->createVerifiedUser();

        $response = $this->actingAs($user)
            ->get(route('admin.sightseeings.index', ['type' => 'sightseeings', 'ref' => 'MMS 1']));

        $response->assertOk();
        $response->assertViewHas('type', 'comparisons');
    }

    public function test_index_filters_by_high_match(): void
    {
        $user = $this->createVerifiedUser();
        $this->createSightseeing(['match' => 90, 'score' => 420]);
        $this->createSightseeing(['match' => 40, 'score' => 200]);

        $response = $this->actingAs($user)->get(route('admin.sightseeings.index', ['filter' => 'high']));

        $response->assertOk();
        $response->assertViewHas('filter', 'high');
    }

    public function test_index_filters_by_low_match(): void
    {
        $user = $this->createVerifiedUser();
        $this->createSightseeing(['match' => 90, 'score' => 420]);
        $this->createSightseeing(['match' => 30, 'score' => 150]);

        $response = $this->actingAs($user)->get(route('admin.sightseeings.index', ['filter' => 'low']));

        $response->assertOk();
        $response->assertViewHas('filter', 'low');
    }

    public function test_index_sorts_by_match(): void
    {
        $user = $this->createVerifiedUser();

        $response = $this->actingAs($user)->get(route('admin.sightseeings.index', ['sort' => 'match', 'dir' => 'asc']));

        $response->assertOk();
        $response->assertViewHas('sortBy', 'match');
        $response->assertViewHas('sortDir', 'asc');
    }

    public function test_index_rejects_invalid_sort_column(): void
    {
        $user = $this->createVerifiedUser();

        $response = $this->actingAs($user)->get(route('admin.sightseeings.index', ['sort' => 'invalid_column']));

        $response->assertOk();
        $response->assertViewHas('sortBy', 'score');
    }

    public function test_show_displays_sightseeing_detail(): void
    {
        $user = $this->createVerifiedUser();
        $sightseeing = $this->createSightseeing();

        $response = $this->actingAs($user)->get(route('admin.sightseeings.show', ['id' => $sightseeing->id]));

        $response->assertOk();
        $response->assertViewIs('admin.sightseeings.show');
        $response->assertViewHas('item');
    }

    public function test_show_returns_404_for_nonexistent_record(): void
    {
        $user = $this->createVerifiedUser();

        $response = $this->actingAs($user)->get(route('admin.sightseeings.show', ['id' => 99999]));

        $response->assertNotFound();
    }

    public function test_admin_can_delete_sightseeing_record(): void
    {
        $user = $this->createVerifiedUser();
        $sightseeing = $this->createSightseeing();
        $permission = Permission::firstOrCreate(['name' => 'manage posts']);
        $user->givePermissionTo($permission);

        $response = $this->actingAs($user)->delete(route('admin.sightseeings.destroy', [
            'id' => $sightseeing->id,
            'type' => 'sightseeings',
        ]));

        $response->assertRedirect(route('admin.sightseeings.index', ['type' => 'sightseeings']));
        $this->assertDatabaseMissing('pet_sightseeings', ['id' => $sightseeing->id]);
    }

    public function test_user_without_permission_cannot_delete_sightseeing_record(): void
    {
        $user = $this->createVerifiedUser();
        $sightseeing = $this->createSightseeing();

        $response = $this->actingAs($user)->delete(route('admin.sightseeings.destroy', [
            'id' => $sightseeing->id,
            'type' => 'sightseeings',
        ]));

        $response->assertForbidden();
        $this->assertDatabaseHas('pet_sightseeings', ['id' => $sightseeing->id]);
    }

    public function test_stats_include_expected_keys(): void
    {
        $user = $this->createVerifiedUser();

        $response = $this->actingAs($user)->get(route('admin.sightseeings.index'));

        $response->assertOk();
        $stats = $response->viewData('stats');

        $this->assertArrayHasKey('total', $stats);
        $this->assertArrayHasKey('high', $stats);
        $this->assertArrayHasKey('medium', $stats);
        $this->assertArrayHasKey('low', $stats);
        $this->assertArrayHasKey('downvoted', $stats);
        $this->assertArrayHasKey('active_lost_pets', $stats);
        $this->assertArrayHasKey('active_other_pets', $stats);
    }

    public function test_the_engine_panel_reads_the_live_matching_threshold(): void
    {
        $settings = app(MatchingSettings::class);
        $settings->matchThreshold = 64;
        $settings->save();

        $this->createSightseeing(['match' => 70, 'score' => 300]);

        $response = $this->actingAs($this->createVerifiedUser())
            ->get(route('admin.sightseeings.index'));

        $response->assertOk();
        $this->assertSame(64, $response->viewData('engine')['threshold']);
        $this->assertSame(1, $response->viewData('stats')['high']);
        $response->assertSee('Match ≥ 64%');
    }

    public function test_a_row_reports_the_post_status_as_a_label(): void
    {
        $this->createSightseeing(['match' => 76, 'score' => 350]);

        $response = $this->actingAs($this->createVerifiedUser())
            ->get(route('admin.sightseeings.index'));

        $response->assertOk();
        $row = $response->viewData('rows')[0];

        $this->assertSame(PostStatus::ACTIVE, $row['lost']['status']);
        $this->assertSame(PostStatus::ACTIVE, $row['other']['status']);
        $response->assertSee('Activo');
    }
}
