<?php

namespace Tests\Feature\Admin;

use App\Actions\ReverseGeoCodeCoordinates;
use App\Http\Controllers\Admin\QuickSightseeingLinkController;
use App\Models\Contact;
use App\Models\FormSubmission;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\QuickSightseeing;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(QuickSightseeingLinkController::class)]
class QuickSightseeingLinkControllerTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        // Bypass authorization for all tests
        Gate::before(function () {
            return true;
        });
    }

    public function test_admin_can_view_linking_form()
    {
        // Arrange
        $admin = User::factory()->create();
        $formSubmission = FormSubmission::create([
            'type' => 'QS',
            'form_id' => 'quick-sighting-v1',
            'event_id' => '20251209-QS-'.Str::random(20),
            'user_id' => $admin->id,
            'payload' => json_encode([
                'pet_species' => 'DOG',
                'pet_gender' => 'M',
                'description' => 'Test dog sighting',
            ]),
        ]);

        // Act
        $response = $this->actingAs($admin)->get(
            route('admin.quick-sightings.link.create', $formSubmission)
        );

        // Assert
        $response->assertOk();
        $response->assertViewIs('admin.quick-sightings.link');
        $response->assertSee('Vincular avistamiento rápido');
    }

    public function test_can_link_quick_sighting_with_matching_species_and_gender()
    {
        // Arrange
        $admin = User::factory()->create();
        $contact = Contact::factory()->create();
        $location = Location::factory()->create();

        $formSubmission = FormSubmission::create([
            'type' => 'QS',
            'form_id' => 'quick-sighting-v1',
            'event_id' => '20251209-QS-'.Str::random(20),
            'user_id' => $admin->id,
            'payload' => json_encode([
                'pet_species' => 'DOG',
                'pet_gender' => 'M',
                'description' => 'Male dog sighted',
                'seen_at' => now()->toISOString(),
            ]),
        ]);

        $pet = Pet::factory()->create(['species' => 'D', 'gender' => 'M']);
        $lostPet = LostPet::create([
            'token' => 'TEST-TOKEN-'.uniqid(),
            'species' => 'D',
            'pet_name' => 'Test Dog',
            'gender' => 'M',
            'status' => 'A',
            'lost_at' => now()->subDays(5),
            'reported_at' => now(),
            'contact_id' => $contact->id,
            'location_id' => $location->id,
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'user_id' => $admin->id,
        ]);

        // Refresh models to ensure they're properly loaded
        $pet->refresh();
        $lostPet->refresh();

        // Verify the link is correct
        $this->assertEquals($pet->id, $lostPet->petable_id);

        // Act
        $response = $this->actingAs($admin)->post(
            route('admin.quick-sightings.link.store', $formSubmission),
            ['pet_id' => $pet->id]
        );

        // Assert
        $response->assertRedirect(route('admin.quick-sightings.show', $formSubmission));
        $response->assertSessionHas('status', 'Avistamiento rápido vinculado exitosamente.');

        $this->assertDatabaseHas('quick_sightseeings', [
            'form_submission_id' => $formSubmission->id,
            'linked_post_id' => $lostPet->id,
            'linked_post_type' => LostPet::class,
            'linked_by' => $admin->id,
        ]);
    }

    public function test_linking_fails_when_species_dont_match()
    {
        // Arrange
        $admin = User::factory()->create();
        $contact = Contact::factory()->create();
        $location = Location::factory()->create();

        // Dog quick sighting
        $formSubmission = FormSubmission::create([
            'type' => 'QS',
            'form_id' => 'quick-sighting-v1',
            'event_id' => '20251209-QS-'.Str::random(20),
            'user_id' => $admin->id,
            'payload' => json_encode([
                'pet_species' => 'DOG',
                'pet_gender' => 'M',
                'description' => 'Dog sighting',
            ]),
        ]);

        // Cat lost pet
        $pet = Pet::factory()->create(['species' => 'C']);
        $lostCat = LostPet::create([
            'token' => 'TEST-TOKEN-'.uniqid(),
            'species' => 'C',
            'pet_name' => 'Test Cat',
            'gender' => 'F',
            'status' => 'A',
            'lost_at' => now()->subDays(5),
            'reported_at' => now(),
            'contact_id' => $contact->id,
            'location_id' => $location->id,
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'user_id' => $admin->id,
        ]);

        // Act
        $response = $this->actingAs($admin)->post(
            route('admin.quick-sightings.link.store', $formSubmission),
            ['pet_id' => $pet->id]
        );

        // Assert
        $response->assertSessionHasErrors('pet_id');
        $this->assertDatabaseMissing('quick_sightseeings', [
            'form_submission_id' => $formSubmission->id,
            'linked_post_id' => $lostCat->id,
        ]);
    }

    public function test_linking_fails_when_gender_doesnt_match()
    {
        // Arrange
        $admin = User::factory()->create();
        $contact = Contact::factory()->create();
        $location = Location::factory()->create();

        // Male dog quick sighting
        $formSubmission = FormSubmission::create([
            'type' => 'QS',
            'form_id' => 'quick-sighting-v1',
            'event_id' => '20251209-QS-'.Str::random(20),
            'user_id' => $admin->id,
            'payload' => json_encode([
                'pet_species' => 'DOG',
                'pet_gender' => 'M',
                'description' => 'Male dog sighting',
            ]),
        ]);

        // Female lost dog
        $pet = Pet::factory()->create(['species' => 'D', 'gender' => 'F']);
        $lostDog = LostPet::create([
            'token' => 'TEST-TOKEN-'.uniqid(),
            'species' => 'D',
            'pet_name' => 'Test Dog',
            'gender' => 'F',
            'status' => 'A',
            'lost_at' => now()->subDays(5),
            'reported_at' => now(),
            'contact_id' => $contact->id,
            'location_id' => $location->id,
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'user_id' => $admin->id,
        ]);

        // Act
        $response = $this->actingAs($admin)->post(
            route('admin.quick-sightings.link.store', $formSubmission),
            ['pet_id' => $pet->id]
        );

        // Assert
        $response->assertSessionHasErrors('pet_id');
        $this->assertDatabaseMissing('quick_sightseeings', [
            'form_submission_id' => $formSubmission->id,
            'linked_post_id' => $lostDog->id,
        ]);
    }

    public function test_linking_succeeds_when_gender_is_undetermined()
    {
        // Arrange
        $admin = User::factory()->create();
        $contact = Contact::factory()->create();
        $location = Location::factory()->create();

        // Undetermined gender quick sighting
        $formSubmission = FormSubmission::create([
            'type' => 'QS',
            'form_id' => 'quick-sighting-v1',
            'event_id' => '20251209-QS-'.Str::random(20),
            'user_id' => $admin->id,
            'payload' => json_encode([
                'pet_species' => 'DOG',
                'pet_gender' => 'U',
                'description' => 'Dog sighting (gender unknown)',
                'seen_at' => now()->toISOString(),
            ]),
        ]);

        // Male lost dog
        $pet = Pet::factory()->create(['species' => 'D', 'gender' => 'M']);
        $lostDog = LostPet::create([
            'token' => 'TEST-TOKEN-'.uniqid(),
            'species' => 'D',
            'pet_name' => 'Test Dog',
            'gender' => 'M',
            'status' => 'A',
            'lost_at' => now()->subDays(5),
            'reported_at' => now(),
            'contact_id' => $contact->id,
            'location_id' => $location->id,
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'user_id' => $admin->id,
        ]);

        // Act
        $response = $this->actingAs($admin)->post(
            route('admin.quick-sightings.link.store', $formSubmission),
            ['pet_id' => $pet->id]
        );

        // Assert
        $response->assertRedirect(route('admin.quick-sightings.show', $formSubmission));
        $this->assertDatabaseHas('quick_sightseeings', [
            'form_submission_id' => $formSubmission->id,
            'linked_post_id' => $lostDog->id,
            'gender' => 'U',
        ]);
    }

    public function test_can_unlink_quick_sighting()
    {
        // Arrange
        $admin = User::factory()->create();
        $contact = Contact::factory()->create();
        $location = Location::factory()->create();

        $formSubmission = FormSubmission::create([
            'type' => 'QS',
            'form_id' => 'quick-sighting-v1',
            'event_id' => '20251209-QS-'.Str::random(20),
            'user_id' => $admin->id,
            'payload' => json_encode([
                'pet_species' => 'DOG',
                'pet_gender' => 'M',
                'description' => 'Dog sighting',
                'seen_at' => now()->toISOString(),
            ]),
        ]);

        $pet = Pet::factory()->create(['species' => 'D']);
        $lostPet = LostPet::create([
            'token' => 'TEST-TOKEN-'.uniqid(),
            'species' => 'D',
            'pet_name' => 'Test Dog',
            'gender' => 'M',
            'status' => 'A',
            'lost_at' => now()->subDays(5),
            'reported_at' => now(),
            'contact_id' => $contact->id,
            'location_id' => $location->id,
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'user_id' => $admin->id,
        ]);

        $quickSightseeing = QuickSightseeing::create([
            'seen_at' => now(),
            'description' => 'Dog sighting',
            'species' => 'DOG',
            'gender' => 'M',
            'form_submission_id' => $formSubmission->id,
            'user_id' => $admin->id,
            'linked_post_id' => $lostPet->id,
            'linked_post_type' => LostPet::class,
            'linked_at' => now(),
            'linked_by' => $admin->id,
        ]);

        // Act
        $response = $this->actingAs($admin)->delete(
            route('admin.quick-sightings.link.destroy', $formSubmission)
        );

        // Assert
        $response->assertRedirect(route('admin.quick-sightings.show', $formSubmission));
        $response->assertSessionHas('status', 'Avistamiento rápido desvinculado exitosamente.');

        $quickSightseeing->refresh();
        $this->assertNull($quickSightseeing->linked_post_id);
        $this->assertNull($quickSightseeing->linked_post_type);
        $this->assertNull($quickSightseeing->linked_at);
        $this->assertNull($quickSightseeing->linked_by);
    }

    public function test_non_quick_sighting_returns_404()
    {
        // Arrange
        $admin = User::factory()->create();
        $formSubmission = FormSubmission::create([
            'type' => 'LD', // Lost Dog, not QS
            'form_id' => 'lost-dog-v1',
            'event_id' => '20251209-LD-'.Str::random(20),
            'user_id' => $admin->id,
            'payload' => json_encode([]),
        ]);

        // Act & Assert
        $response = $this->actingAs($admin)->get(
            route('admin.quick-sightings.link.create', $formSubmission)
        );
        $response->assertNotFound();

        $response = $this->actingAs($admin)->post(
            route('admin.quick-sightings.link.store', $formSubmission),
            ['pet_id' => 1]
        );
        $response->assertNotFound();

        $response = $this->actingAs($admin)->delete(
            route('admin.quick-sightings.link.destroy', $formSubmission)
        );
        $response->assertNotFound();
    }

    public function test_reverse_geocoding_populates_manual_location_when_gps_is_present()
    {
        // Arrange
        $admin = User::factory()->create();
        $contact = Contact::factory()->create();
        $location = Location::factory()->create();

        $testLatitude = -34.603722;
        $testLongitude = -58.381592;
        $expectedAddress = 'Av. de Mayo 1370, C1085 CABA, Argentina';

        // Mock the reverse geocoding action
        $mockReverseGeoCode = $this->createMock(ReverseGeoCodeCoordinates::class);
        $mockReverseGeoCode->expects($this->once())
            ->method('execute')
            ->with($testLatitude, $testLongitude)
            ->willReturn([
                'formatted_address' => $expectedAddress,
                'address_components' => [],
            ]);

        $this->app->instance(ReverseGeoCodeCoordinates::class, $mockReverseGeoCode);

        // Form submission with GPS coordinates but no manual_location
        $formSubmission = FormSubmission::create([
            'type' => 'QS',
            'form_id' => 'quick-sighting-v1',
            'event_id' => '20251216-QS-'.Str::random(20),
            'user_id' => $admin->id,
            'payload' => json_encode([
                'pet_species' => 'DOG',
                'pet_gender' => 'M',
                'description' => 'Dog sighting with GPS',
                'seen_at' => now()->toISOString(),
                'gps_latitude' => $testLatitude,
                'gps_longitude' => $testLongitude,
                'gps_accuracy' => 10.5,
                // No manual_location provided
            ]),
        ]);

        $pet = Pet::factory()->create(['species' => 'D', 'gender' => 'M']);
        $lostPet = LostPet::create([
            'token' => 'TEST-TOKEN-'.uniqid(),
            'species' => 'D',
            'pet_name' => 'Test Dog',
            'gender' => 'M',
            'status' => 'A',
            'lost_at' => now()->subDays(5),
            'reported_at' => now(),
            'contact_id' => $contact->id,
            'location_id' => $location->id,
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'user_id' => $admin->id,
        ]);

        // Act
        $response = $this->actingAs($admin)->post(
            route('admin.quick-sightings.link.store', $formSubmission),
            ['pet_id' => $pet->id]
        );

        // Assert
        $response->assertRedirect(route('admin.quick-sightings.show', $formSubmission));
        $response->assertSessionHas('status', 'Avistamiento rápido vinculado exitosamente.');

        $this->assertDatabaseHas('quick_sightseeings', [
            'form_submission_id' => $formSubmission->id,
            'linked_post_id' => $lostPet->id,
            'gps_latitude' => $testLatitude,
            'gps_longitude' => $testLongitude,
            'manual_location' => $expectedAddress,
        ]);
    }

    public function test_manual_location_is_preserved_when_provided()
    {
        // Arrange
        $admin = User::factory()->create();
        $contact = Contact::factory()->create();
        $location = Location::factory()->create();

        $testLatitude = -34.603722;
        $testLongitude = -58.381592;
        $manualLocation = 'Plaza de Mayo, Buenos Aires';

        // Mock should NOT be called since manual_location is already provided
        $mockReverseGeoCode = $this->createMock(ReverseGeoCodeCoordinates::class);
        $mockReverseGeoCode->expects($this->never())
            ->method('execute');

        $this->app->instance(ReverseGeoCodeCoordinates::class, $mockReverseGeoCode);

        // Form submission with both GPS and manual_location
        $formSubmission = FormSubmission::create([
            'type' => 'QS',
            'form_id' => 'quick-sighting-v1',
            'event_id' => '20251216-QS-'.Str::random(20),
            'user_id' => $admin->id,
            'payload' => json_encode([
                'pet_species' => 'DOG',
                'pet_gender' => 'M',
                'description' => 'Dog sighting with manual location',
                'seen_at' => now()->toISOString(),
                'gps_latitude' => $testLatitude,
                'gps_longitude' => $testLongitude,
                'manual_location' => $manualLocation,
            ]),
        ]);

        $pet = Pet::factory()->create(['species' => 'D', 'gender' => 'M']);
        $lostPet = LostPet::create([
            'token' => 'TEST-TOKEN-'.uniqid(),
            'species' => 'D',
            'pet_name' => 'Test Dog',
            'gender' => 'M',
            'status' => 'A',
            'lost_at' => now()->subDays(5),
            'reported_at' => now(),
            'contact_id' => $contact->id,
            'location_id' => $location->id,
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'user_id' => $admin->id,
        ]);

        // Act
        $response = $this->actingAs($admin)->post(
            route('admin.quick-sightings.link.store', $formSubmission),
            ['pet_id' => $pet->id]
        );

        // Assert
        $response->assertRedirect(route('admin.quick-sightings.show', $formSubmission));

        $this->assertDatabaseHas('quick_sightseeings', [
            'form_submission_id' => $formSubmission->id,
            'manual_location' => $manualLocation, // Should keep the original manual location
        ]);
    }
}
