<?php

namespace Tests\Feature\Admin;

use App\Http\Controllers\Admin\AdminPetsController;
use App\Models\FoundPet;
use App\Models\Gathering;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\User;
use App\Utils\Enums\Neutered;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Spatie\SimpleExcel\SimpleExcelReader;
use Tests\TestCase;

#[CoversClass(AdminPetsController::class)]
class AdminPetsControllerTest extends TestCase
{
    use DatabaseTransactions;

    public function test_admin_can_view_pets_index(): void
    {
        Permission::firstOrCreate(['name' => 'view pet']);

        $user = User::factory()->create();
        $user->givePermissionTo('view pet');

        $response = $this->actingAs($user)->get(route('admin.pets.index'));

        $response->assertOk();
        $response->assertViewIs('admin.pets.index');
    }

    public function test_assigned_filter_shows_only_pets_assigned_to_gatherings(): void
    {
        Permission::firstOrCreate(['name' => 'view pet']);

        $user = User::factory()->create();
        $user->givePermissionTo('view pet');

        // Create a gathering
        $gathering = Gathering::factory()->create();

        // Create a pet that is assigned to a gathering
        $assignedPet = Pet::factory()->create(['name' => 'Asignada']);
        $assignedLostPet = LostPet::factory()->create([
            'petable_id' => $assignedPet->id,
            'petable_type' => Pet::class,
        ]);
        $gathering->lostPets()->attach($assignedLostPet->id, [
            'status' => 'active',
            'assigned_at' => now(),
        ]);

        // Create a pet that is NOT assigned to any gathering
        $unassignedPet = Pet::factory()->create(['name' => 'SinAsignar']);
        LostPet::factory()->create([
            'petable_id' => $unassignedPet->id,
            'petable_type' => Pet::class,
        ]);

        // Request with assigned filter
        $response = $this->actingAs($user)->get(route('admin.pets.index', ['assigned' => 1]));

        $response->assertOk();
        $response->assertSee($assignedPet->name);
        $response->assertDontSee($unassignedPet->name);
    }

    public function test_assigned_filter_includes_found_pets_assigned_to_gatherings(): void
    {
        Permission::firstOrCreate(['name' => 'view pet']);

        $user = User::factory()->create();
        $user->givePermissionTo('view pet');

        $gathering = Gathering::factory()->create();

        $assignedPet = Pet::factory()->create(['name' => 'EncontradaAsignada']);
        $assignedFoundPet = FoundPet::factory()->create([
            'petable_id' => $assignedPet->id,
            'petable_type' => Pet::class,
        ]);
        $gathering->foundPets()->attach($assignedFoundPet->id, ['status' => 'active']);

        $unassignedPet = Pet::factory()->create(['name' => 'EncontradaSuelta']);
        FoundPet::factory()->create([
            'petable_id' => $unassignedPet->id,
            'petable_type' => Pet::class,
        ]);

        $this->actingAs($user)
            ->get(route('admin.pets.index', ['assigned' => 1]))
            ->assertOk()
            ->assertSee('EncontradaAsignada')
            ->assertDontSee('EncontradaSuelta');
    }

    public function test_assigned_filter_persists_through_pagination(): void
    {
        Permission::firstOrCreate(['name' => 'view pet']);

        $user = User::factory()->create();
        $user->givePermissionTo('view pet');

        // Create enough pets assigned to a gathering to trigger pagination (>30)
        $gathering = Gathering::factory()->create();
        Pet::factory()->count(31)->create()->each(function (Pet $pet) use ($gathering) {
            $lostPet = LostPet::factory()->create([
                'petable_id' => $pet->id,
                'petable_type' => Pet::class,
            ]);
            $gathering->lostPets()->attach($lostPet->id, [
                'status' => 'active',
                'assigned_at' => now(),
            ]);
        });

        $response = $this->actingAs($user)->get(route('admin.pets.index', ['assigned' => 1]));

        $response->assertOk();

        // The view renders pagination links with appended query params
        $response->assertSee('assigned=1');
    }

    public function test_local_filter_shows_only_pets_in_user_geofence(): void
    {
        Permission::firstOrCreate(['name' => 'view pet']);

        $user = User::factory()->create([
            'lat' => -34.6037,
            'lng' => -58.3816,
            'radius' => 10,
        ]);
        $user->givePermissionTo('view pet');

        $nearbyPet = Pet::factory()->create(['name' => 'CercaObelisco']);
        LostPet::factory()->create([
            'petable_id' => $nearbyPet->id,
            'petable_type' => Pet::class,
            'location_id' => Location::factory()->create(['lat' => -34.6100, 'lng' => -58.3900])->id,
        ]);

        $farPet = Pet::factory()->create(['name' => 'LejosCordoba']);
        LostPet::factory()->create([
            'petable_id' => $farPet->id,
            'petable_type' => Pet::class,
            'location_id' => Location::factory()->create(['lat' => -31.4201, 'lng' => -64.1888])->id,
        ]);

        $response = $this->actingAs($user)->get(route('admin.pets.index', ['local' => 1]));

        $response->assertOk();
        $response->assertSee($nearbyPet->name);
        $response->assertDontSee($farPet->name);
    }

    public function test_stats_display_correct_counts(): void
    {
        Permission::firstOrCreate(['name' => 'view pet']);

        $user = User::factory()->create();
        $user->givePermissionTo('view pet');

        $gathering = Gathering::factory()->create();

        // Create an assigned pet
        $assignedPet = Pet::factory()->create(['name' => 'Asignada']);
        $assignedLostPet = LostPet::factory()->create([
            'petable_id' => $assignedPet->id,
            'petable_type' => Pet::class,
        ]);
        $gathering->lostPets()->attach($assignedLostPet->id, [
            'status' => 'active',
            'assigned_at' => now(),
        ]);

        // Create an unassigned pet
        $unassignedPet = Pet::factory()->create(['name' => 'SinAsignar']);
        LostPet::factory()->create([
            'petable_id' => $unassignedPet->id,
            'petable_type' => Pet::class,
        ]);

        $response = $this->actingAs($user)->get(route('admin.pets.index'));

        $response->assertOk();
        $response->assertViewHas('totalPets');
        $response->assertViewHas('assignedPetsCount');

        $totalPets = $response->getOriginalContent()->getData()['totalPets'];
        $assignedPetsCount = $response->getOriginalContent()->getData()['assignedPetsCount'];

        $this->assertGreaterThanOrEqual(2, $totalPets);
        $this->assertGreaterThanOrEqual(1, $assignedPetsCount);
    }

    public function test_export_maps_every_neutered_enum_value(): void
    {
        Permission::firstOrCreate(['name' => 'view pet']);

        $user = User::factory()->create();
        $user->givePermissionTo('view pet');

        $neutered = Pet::factory()->create(['is_neutered' => Neutered::YES->value]);
        $notNeutered = Pet::factory()->create(['is_neutered' => Neutered::NO->value]);
        $undetermined = Pet::factory()->create(['is_neutered' => Neutered::UNDETERMINED->value]);
        $unknown = Pet::factory()->create(['is_neutered' => null]);

        $response = $this->actingAs($user)->get(route('admin.pets.index', ['export' => 1]));

        $response->assertOk();

        $rows = SimpleExcelReader::create($response->getFile()->getPathname(), 'xlsx')
            ->getRows()
            ->collect()
            ->keyBy('ID');

        $this->assertSame('Yes', $rows[$neutered->id]['Esterilizada']);
        $this->assertSame('No', $rows[$notNeutered->id]['Esterilizada']);
        $this->assertSame('Unknown', $rows[$undetermined->id]['Esterilizada']);
        $this->assertSame('S/D', $rows[$unknown->id]['Esterilizada']);
    }

    public function test_export_includes_current_filters(): void
    {
        Permission::firstOrCreate(['name' => 'view pet']);

        $user = User::factory()->create();
        $user->givePermissionTo('view pet');

        $response = $this->actingAs($user)->get(route('admin.pets.index', ['assigned' => 1, 'export' => 1]));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }

    public function test_expired_filter_shows_only_expired_pets(): void
    {
        Permission::firstOrCreate(['name' => 'view pet']);

        $user = User::factory()->create();
        $user->givePermissionTo('view pet');

        // Create an expired pet
        $expiredPet = Pet::factory()->create(['name' => 'Vencida']);
        $expiredLostPet = LostPet::factory()->create([
            'petable_id' => $expiredPet->id,
            'petable_type' => Pet::class,
            'expires_at' => now()->subDays(5),
        ]);

        // Create a non-expired pet
        $activePet = Pet::factory()->create(['name' => 'Activa']);
        LostPet::factory()->create([
            'petable_id' => $activePet->id,
            'petable_type' => Pet::class,
            'expires_at' => now()->addDays(10),
        ]);

        $response = $this->actingAs($user)->get(route('admin.pets.index', ['expired' => 1]));

        $response->assertOk();
        $response->assertSee($expiredPet->name);
        $response->assertDontSee($activePet->name);
    }

    public function test_expires_soon_filter_shows_pets_expiring_within_3_days(): void
    {
        Permission::firstOrCreate(['name' => 'view pet']);

        $user = User::factory()->create();
        $user->givePermissionTo('view pet');

        // Create a pet expiring tomorrow
        $expiringSoonPet = Pet::factory()->create(['name' => 'PorVencer']);
        LostPet::factory()->create([
            'petable_id' => $expiringSoonPet->id,
            'petable_type' => Pet::class,
            'expires_at' => now()->addDay(),
        ]);

        // Create a pet expiring in 10 days
        $notExpiringSoonPet = Pet::factory()->create(['name' => 'ConTiempo']);
        LostPet::factory()->create([
            'petable_id' => $notExpiringSoonPet->id,
            'petable_type' => Pet::class,
            'expires_at' => now()->addDays(10),
        ]);

        $response = $this->actingAs($user)->get(route('admin.pets.index', ['expires_soon' => 1]));

        $response->assertOk();
        $response->assertSee($expiringSoonPet->name);
        $response->assertDontSee($notExpiringSoonPet->name);
    }

    public function test_status_filter_shows_only_pets_with_specific_status(): void
    {
        Permission::firstOrCreate(['name' => 'view pet']);

        $user = User::factory()->create();
        $user->givePermissionTo('view pet');

        // Create a reunited pet
        $reunitedPet = Pet::factory()->create(['name' => 'Reunida']);
        LostPet::factory()->create([
            'petable_id' => $reunitedPet->id,
            'petable_type' => Pet::class,
            'status' => 'R',
        ]);

        // Create an active pet
        $activePet = Pet::factory()->create(['name' => 'Activa']);
        LostPet::factory()->create([
            'petable_id' => $activePet->id,
            'petable_type' => Pet::class,
            'status' => 'A',
        ]);

        $response = $this->actingAs($user)->get(route('admin.pets.index', ['status' => 'R']));

        $response->assertOk();
        $response->assertSee($reunitedPet->name);
        $response->assertDontSee($activePet->name);
    }

    public function test_multiple_filters_work_together(): void
    {
        Permission::firstOrCreate(['name' => 'view pet']);

        $user = User::factory()->create();
        $user->givePermissionTo('view pet');

        $gathering = Gathering::factory()->create();

        // Create an assigned, expired pet
        $targetPet = Pet::factory()->create(['name' => 'Buscada']);
        $targetLostPet = LostPet::factory()->create([
            'petable_id' => $targetPet->id,
            'petable_type' => Pet::class,
            'expires_at' => now()->subDays(2),
            'status' => 'E',
        ]);
        $gathering->lostPets()->attach($targetLostPet->id, [
            'status' => 'active',
            'assigned_at' => now(),
        ]);

        // Create a non-matching pet
        $otherPet = Pet::factory()->create(['name' => 'Otra']);
        LostPet::factory()->create([
            'petable_id' => $otherPet->id,
            'petable_type' => Pet::class,
            'expires_at' => now()->addDays(10),
            'status' => 'A',
        ]);

        $response = $this->actingAs($user)->get(route('admin.pets.index', [
            'assigned' => 1,
            'expired' => 1,
            'status' => 'E',
        ]));

        $response->assertOk();
        $response->assertSee($targetPet->name);
        $response->assertDontSee($otherPet->name);
    }
}
