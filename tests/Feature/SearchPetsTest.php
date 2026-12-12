<?php

namespace Tests\Feature;

use App\Http\Controllers\SearchPetsController;
use App\Models\Contact;
use App\Models\FoundPet;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\User;
use App\Utils\Enums\Gender;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Species;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(SearchPetsController::class)]
class SearchPetsTest extends TestCase
{
    use DatabaseTransactions;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_it_displays_unified_search_page()
    {
        $response = $this->get(route('search-pets.index'));

        $response->assertStatus(200);
        $response->assertViewIs('forms.search.unified');
        $response->assertViewHas(['tags', 'catBreeds', 'dogBreeds', 'coatColors', 'initialFilters']);
    }

    public function test_it_parses_url_parameters_into_initial_filters()
    {
        $response = $this->get(route('search-pets.index', [
            'condition' => 'lost',
            'species' => Species::DOG->value,
            'city' => 'Buenos Aires',
            'radius' => 50,
        ]));

        $response->assertStatus(200);

        $initialFilters = $response->viewData('initialFilters');
        $this->assertEquals('lost', $initialFilters['condition']);
        $this->assertEquals(Species::DOG->value, $initialFilters['species']);
        $this->assertEquals('Buenos Aires', $initialFilters['city']);
        $this->assertEquals(50, $initialFilters['radius']);
    }

    public function test_it_returns_search_results_as_json_via_get()
    {
        // Create test data
        $pet = Pet::factory()->create([
            'species' => Species::DOG->value,
            'gender' => Gender::MALE->value,
        ]);

        $location = Location::factory()->create([
            'lat' => -34.6037,
            'lng' => -58.3816,
        ]);

        $contact = Contact::factory()->create();

        LostPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'location_id' => $location->id,
            'contact_id' => $contact->id,
            'user_id' => $this->user->id,
            'status' => PostStatus::ACTIVE->value,
            'species' => Species::DOG->value,
            'gender' => Gender::MALE->value,
            'pet_name' => 'Bobby',
            'lost_at' => now()->subDays(2),
        ]);

        $response = $this->get(route('search-pets.search-ajax', [
            'condition' => 'lost',
            'species' => Species::DOG->value,
            'pet_species' => Species::DOG->value,
            'latitude' => -34.6037,
            'longitude' => -58.3816,
            'radius' => 10,
            'day' => (int) date('d'),
            'month' => (int) date('m'),
            'year' => (int) date('Y'),
        ]));

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
        ]);

        $data = $response->json();
        $this->assertGreaterThan(0, count($data['pets']));
        $this->assertEquals('Bobby', $data['pets'][0]['name']);
    }

    public function test_it_filters_by_species()
    {
        // Create dog
        $dog = Pet::factory()->create(['species' => Species::DOG->value]);
        $dogLocation = Location::factory()->create();
        $dogContact = Contact::factory()->create();

        LostPet::factory()->create([
            'petable_id' => $dog->id,
            'petable_type' => Pet::class,
            'location_id' => $dogLocation->id,
            'contact_id' => $dogContact->id,
            'user_id' => $this->user->id,
            'species' => Species::DOG->value,
            'status' => PostStatus::ACTIVE->value,
            'pet_name' => 'Rex',
            'lost_at' => now()->subDays(1),
        ]);

        // Create cat
        $cat = Pet::factory()->create(['species' => Species::CAT->value]);
        $catLocation = Location::factory()->create();
        $catContact = Contact::factory()->create();

        LostPet::factory()->create([
            'petable_id' => $cat->id,
            'petable_type' => Pet::class,
            'location_id' => $catLocation->id,
            'contact_id' => $catContact->id,
            'user_id' => $this->user->id,
            'species' => Species::CAT->value,
            'status' => PostStatus::ACTIVE->value,
            'pet_name' => 'Michi',
            'lost_at' => now()->subDays(1),
        ]);

        // Search for dogs only
        $response = $this->get(route('search-pets.search-ajax', [
            'condition' => 'lost',
            'species' => Species::DOG->value,
            'pet_species' => Species::DOG->value,
            'day' => (int) date('d'),
            'month' => (int) date('m'),
            'year' => (int) date('Y'),
        ]));

        $response->assertStatus(200);
        $data = $response->json();

        $this->assertTrue($data['success']);
        $this->assertCount(1, $data['pets']);
        $this->assertEquals('Rex', $data['pets'][0]['name']);
    }

    public function test_it_filters_by_post_type()
    {
        $pet1 = Pet::factory()->create(['species' => Species::DOG->value]);
        $location1 = Location::factory()->create();
        $contact1 = Contact::factory()->create();

        // Create lost pet
        LostPet::factory()->create([
            'petable_id' => $pet1->id,
            'petable_type' => Pet::class,
            'location_id' => $location1->id,
            'contact_id' => $contact1->id,
            'user_id' => $this->user->id,
            'species' => Species::DOG->value,
            'status' => PostStatus::ACTIVE->value,
            'pet_name' => 'Lost Dog',
            'lost_at' => now()->subDays(1),
        ]);

        $pet2 = Pet::factory()->create(['species' => Species::DOG->value]);
        $location2 = Location::factory()->create();
        $contact2 = Contact::factory()->create();

        // Create found pet
        FoundPet::factory()->create([
            'petable_id' => $pet2->id,
            'petable_type' => Pet::class,
            'location_id' => $location2->id,
            'contact_id' => $contact2->id,
            'user_id' => $this->user->id,
            'species' => Species::DOG->value,
            'status' => PostStatus::ACTIVE->value,
            'pet_name' => 'Found Dog',
            'found_at' => now()->subDays(1),
        ]);

        // Search for lost pets only
        $responseLost = $this->get(route('search-pets.search-ajax', [
            'condition' => 'lost',
            'species' => Species::DOG->value,
            'pet_species' => Species::DOG->value,
            'day' => (int) date('d'),
            'month' => (int) date('m'),
            'year' => (int) date('Y'),
        ]));

        $dataLost = $responseLost->json();
        $this->assertCount(1, $dataLost['pets']);
        $this->assertEquals('Lost Dog', $dataLost['pets'][0]['name']);

        // Search for found pets only
        $responseFound = $this->get(route('search-pets.search-ajax', [
            'condition' => 'found',
            'species' => Species::DOG->value,
            'pet_species' => Species::DOG->value,
            'day' => (int) date('d'),
            'month' => (int) date('m'),
            'year' => (int) date('Y'),
        ]));

        $dataFound = $responseFound->json();
        $this->assertCount(1, $dataFound['pets']);
        $this->assertEquals('Found Dog', $dataFound['pets'][0]['name']);
    }

    public function test_it_filters_by_pet_name()
    {
        $pet1 = Pet::factory()->create(['species' => Species::DOG->value]);
        $location1 = Location::factory()->create();
        $contact1 = Contact::factory()->create();

        LostPet::factory()->create([
            'petable_id' => $pet1->id,
            'petable_type' => Pet::class,
            'location_id' => $location1->id,
            'contact_id' => $contact1->id,
            'user_id' => $this->user->id,
            'species' => Species::DOG->value,
            'status' => PostStatus::ACTIVE->value,
            'pet_name' => 'Bobby',
            'lost_at' => now()->subDays(1),
        ]);

        $pet2 = Pet::factory()->create(['species' => Species::DOG->value]);
        $location2 = Location::factory()->create();
        $contact2 = Contact::factory()->create();

        LostPet::factory()->create([
            'petable_id' => $pet2->id,
            'petable_type' => Pet::class,
            'location_id' => $location2->id,
            'contact_id' => $contact2->id,
            'user_id' => $this->user->id,
            'species' => Species::DOG->value,
            'status' => PostStatus::ACTIVE->value,
            'pet_name' => 'Max',
            'lost_at' => now()->subDays(1),
        ]);

        $response = $this->get(route('search-pets.search-ajax', [
            'condition' => 'lost',
            'pet_name' => 'Bob',
            'species' => Species::DOG->value,
            'pet_species' => Species::DOG->value,
            'day' => (int) date('d'),
            'month' => (int) date('m'),
            'year' => (int) date('Y'),
        ]));

        $data = $response->json();
        $this->assertCount(1, $data['pets']);
        $this->assertEquals('Bobby', $data['pets'][0]['name']);
    }

    public function test_it_filters_by_gender()
    {
        $malePet = Pet::factory()->create([
            'species' => Species::DOG->value,
            'gender' => Gender::MALE->value,
        ]);
        $location1 = Location::factory()->create();
        $contact1 = Contact::factory()->create();

        LostPet::factory()->create([
            'petable_id' => $malePet->id,
            'petable_type' => Pet::class,
            'location_id' => $location1->id,
            'contact_id' => $contact1->id,
            'user_id' => $this->user->id,
            'species' => Species::DOG->value,
            'gender' => Gender::MALE->value,
            'status' => PostStatus::ACTIVE->value,
            'pet_name' => 'Male Dog',
            'lost_at' => now()->subDays(1),
        ]);

        $femalePet = Pet::factory()->create([
            'species' => Species::DOG->value,
            'gender' => Gender::FEMALE->value,
        ]);
        $location2 = Location::factory()->create();
        $contact2 = Contact::factory()->create();

        LostPet::factory()->create([
            'petable_id' => $femalePet->id,
            'petable_type' => Pet::class,
            'location_id' => $location2->id,
            'contact_id' => $contact2->id,
            'user_id' => $this->user->id,
            'species' => Species::DOG->value,
            'gender' => Gender::FEMALE->value,
            'status' => PostStatus::ACTIVE->value,
            'pet_name' => 'Female Dog',
            'lost_at' => now()->subDays(1),
        ]);

        $response = $this->get(route('search-pets.search-ajax', [
            'condition' => 'lost',
            'species' => Species::DOG->value,
            'pet_species' => Species::DOG->value,
            'pet_gender' => Gender::MALE->value,
            'day' => (int) date('d'),
            'month' => (int) date('m'),
            'year' => (int) date('Y'),
        ]));

        $data = $response->json();
        $this->assertCount(1, $data['pets']);
        $this->assertEquals('Male Dog', $data['pets'][0]['name']);
    }

    public function test_it_filters_by_status_extended_mode()
    {
        $pet1 = Pet::factory()->create(['species' => Species::DOG->value]);
        $location1 = Location::factory()->create();
        $contact1 = Contact::factory()->create();

        // Active pet
        LostPet::factory()->create([
            'petable_id' => $pet1->id,
            'petable_type' => Pet::class,
            'location_id' => $location1->id,
            'contact_id' => $contact1->id,
            'user_id' => $this->user->id,
            'species' => Species::DOG->value,
            'status' => PostStatus::ACTIVE->value,
            'pet_name' => 'Active Dog',
            'lost_at' => now()->subDays(1),
        ]);

        $pet2 = Pet::factory()->create(['species' => Species::DOG->value]);
        $location2 = Location::factory()->create();
        $contact2 = Contact::factory()->create();

        // Expired pet
        LostPet::factory()->create([
            'petable_id' => $pet2->id,
            'petable_type' => Pet::class,
            'location_id' => $location2->id,
            'contact_id' => $contact2->id,
            'user_id' => $this->user->id,
            'species' => Species::DOG->value,
            'status' => PostStatus::EXPIRED->value,
            'pet_name' => 'Expired Dog',
            'lost_at' => now()->subDays(1),
        ]);

        // Without extended mode - should only get active
        $responseNormal = $this->get(route('search-pets.search-ajax', [
            'condition' => 'lost',
            'species' => Species::DOG->value,
            'pet_species' => Species::DOG->value,
            'extended_mode' => '0',
            'day' => (int) date('d'),
            'month' => (int) date('m'),
            'year' => (int) date('Y'),
        ]));

        $dataNormal = $responseNormal->json();
        $this->assertCount(1, $dataNormal['pets']);
        $this->assertEquals('Active Dog', $dataNormal['pets'][0]['name']);

        // With extended mode - should get both
        $responseExtended = $this->get(route('search-pets.search-ajax', [
            'condition' => 'lost',
            'species' => Species::DOG->value,
            'pet_species' => Species::DOG->value,
            'extended_mode' => '1',
            'day' => (int) date('d'),
            'month' => (int) date('m'),
            'year' => (int) date('Y'),
        ]));

        $dataExtended = $responseExtended->json();
        $this->assertCount(2, $dataExtended['pets']);
    }

    public function test_it_validates_search_parameters()
    {
        $response = $this->get(route('search-pets.search-ajax', [
            'radius' => 'invalid', // Should be integer
            'size' => 'abc', // Should be integer
        ]));

        // Should handle validation gracefully
        $response->assertStatus(302); // Redirect due to validation error
    }

    public function test_old_search_urls_redirect_to_new_unified_route()
    {
        $response = $this->get('/buscar/mascotas');
        $response->assertRedirect(route('search-pets.index'));

        $response = $this->get('/buscar/mascotas/avanzado');
        $response->assertRedirect(route('search-pets.index'));

        $response = $this->get('/buscar/mascotas/resultados');
        $response->assertRedirect(route('search-pets.index'));
    }

    public function test_it_accepts_both_get_and_post_for_search_ajax()
    {
        $pet = Pet::factory()->create(['species' => Species::DOG->value]);
        $location = Location::factory()->create();
        $contact = Contact::factory()->create();

        LostPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'location_id' => $location->id,
            'contact_id' => $contact->id,
            'user_id' => $this->user->id,
            'species' => Species::DOG->value,
            'status' => PostStatus::ACTIVE->value,
            'pet_name' => 'Test Dog',
            'lost_at' => now()->subDays(1),
        ]);

        $params = [
            'condition' => 'lost',
            'species' => Species::DOG->value,
            'pet_species' => Species::DOG->value,
            'day' => (int) date('d'),
            'month' => (int) date('m'),
            'year' => (int) date('Y'),
        ];

        // Test GET
        $responseGet = $this->get(route('search-pets.search-ajax', $params));
        $responseGet->assertStatus(200);
        $responseGet->assertJson(['success' => true]);

        // Test POST
        $responsePost = $this->post(route('search-pets.search-ajax'), $params);
        $responsePost->assertStatus(200);
        $responsePost->assertJson(['success' => true]);
    }
}
