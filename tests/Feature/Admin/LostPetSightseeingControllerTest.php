<?php

namespace Tests\Feature\Admin;

use App\Http\Controllers\Admin\LostPetSightseeingController;
use App\Models\Contact;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\QuickSightseeing;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(LostPetSightseeingController::class)]
class LostPetSightseeingControllerTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Gate::before(fn () => true);
    }

    private function makeLostPet(User $admin, string $species = 'D', string $gender = 'M'): array
    {
        $contact = Contact::factory()->create();
        $location = Location::factory()->create(['lat' => -34.6037, 'lng' => -58.3816]);
        $pet = Pet::factory()->create(['species' => $species, 'gender' => $gender]);

        $lostPet = LostPet::create([
            'token' => 'TEST-TOKEN-'.uniqid(),
            'species' => $species,
            'pet_name' => 'Rex',
            'gender' => $gender,
            'status' => 'A',
            'lost_at' => now()->subDays(2),
            'reported_at' => now(),
            'contact_id' => $contact->id,
            'location_id' => $location->id,
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'user_id' => $admin->id,
        ]);

        return [$pet->fresh(), $lostPet];
    }

    public function test_admin_can_view_create_form(): void
    {
        $admin = User::factory()->create();
        [$pet] = $this->makeLostPet($admin);

        $response = $this->actingAs($admin)->get(route('admin.pets.sightseeing.create', $pet));

        $response->assertOk();
        $response->assertViewIs('admin.pets.sightseeing-create');
        $response->assertSee('Agregar avistamiento');
    }

    public function test_create_returns_404_when_pet_has_no_lost_post(): void
    {
        $admin = User::factory()->create();
        $pet = Pet::factory()->create(['species' => 'D']);

        $response = $this->actingAs($admin)->get(route('admin.pets.sightseeing.create', $pet));

        $response->assertNotFound();
    }

    public function test_admin_can_store_sighting_linked_to_lost_pet(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create();
        [$pet, $lostPet] = $this->makeLostPet($admin, 'D', 'M');

        $response = $this->actingAs($admin)->post(
            route('admin.pets.sightseeing.store', $pet),
            [
                'gps_latitude' => -34.6100,
                'gps_longitude' => -58.4000,
                'manual_location' => 'Av. Corrientes 1234',
                'seen_at' => now()->subHour()->format('Y-m-d\TH:i'),
                'description' => 'Vi al perro cerca de la plaza.',
            ]
        );

        $response->assertRedirect(route('admin.pets.edit', $pet));
        $response->assertSessionHas('status');

        $this->assertDatabaseHas('quick_sightseeings', [
            'linked_post_id' => $lostPet->id,
            'linked_post_type' => LostPet::class,
            'linked_by' => $admin->id,
            'species' => 'DOG',
            'gender' => 'M',
            'manual_location' => 'Av. Corrientes 1234',
            'description' => 'Vi al perro cerca de la plaza.',
        ]);

        $this->assertDatabaseHas('form_submissions', [
            'type' => 'QS',
            'form_id' => 'admin-manual-sighting-v1',
            'user_id' => $admin->id,
        ]);
    }

    public function test_store_accepts_optional_photo_and_no_description(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create();
        [$pet] = $this->makeLostPet($admin, 'C', 'F');

        $photo = UploadedFile::fake()->image('cat.jpg', 800, 600);

        $response = $this->actingAs($admin)->post(
            route('admin.pets.sightseeing.store', $pet),
            [
                'gps_latitude' => -34.5,
                'gps_longitude' => -58.5,
                'seen_at' => now()->subMinutes(30)->format('Y-m-d\TH:i'),
                'photo' => $photo,
            ]
        );

        $response->assertRedirect();
        $response->assertSessionDoesntHaveErrors();

        $qs = QuickSightseeing::latest('id')->first();
        $this->assertNotNull($qs);
        $this->assertSame('CAT', $qs->species);
        $this->assertSame('F', $qs->gender);
        $this->assertNull($qs->description);
        $this->assertCount(1, $qs->getMedia('photos'));
    }

    public function test_store_requires_gps_coordinates_and_seen_at(): void
    {
        $admin = User::factory()->create();
        [$pet] = $this->makeLostPet($admin);

        $response = $this->actingAs($admin)->post(
            route('admin.pets.sightseeing.store', $pet),
            ['description' => 'sin gps']
        );

        $response->assertSessionHasErrors(['gps_latitude', 'gps_longitude', 'seen_at']);
    }

    public function test_store_rejects_future_seen_at(): void
    {
        $admin = User::factory()->create();
        [$pet] = $this->makeLostPet($admin);

        $response = $this->actingAs($admin)->post(
            route('admin.pets.sightseeing.store', $pet),
            [
                'gps_latitude' => -34.6,
                'gps_longitude' => -58.4,
                'seen_at' => now()->addDay()->format('Y-m-d\TH:i'),
            ]
        );

        $response->assertSessionHasErrors('seen_at');
    }
}
