<?php

namespace Tests\Feature\API\V1;

use App\Enums\MediaCategory;
use App\Enums\MediaVisibility;
use App\Http\Controllers\API\V1\PublicPetController;
use App\Http\Resources\PublicPetResource;
use App\Models\FoundPet;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\Pet;
use App\Services\Media\MediaClassification;
use App\Services\PublicApi\PublicPetQueryService;
use App\Utils\Enums\Gender;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Species;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Tests\TestCase;

#[CoversClass(PublicPetController::class)]
#[CoversClass(PublicPetQueryService::class)]
#[CoversClass(PublicPetResource::class)]
class PublicPetApiTest extends TestCase
{
    use RefreshDatabase;

    private function publicLostPet(array $overrides = [], array $petOverrides = [], array $locationOverrides = []): LostPet
    {
        $pet = Pet::factory()->create(array_merge([
            'species' => Species::DOG->value,
            'gender' => Gender::MALE->value,
        ], $petOverrides));

        $location = Location::factory()->create(array_merge([
            'state' => 'Buenos Aires',
            'city' => 'La Plata',
            'lat' => -34.9214,
            'lng' => -57.9544,
        ], $locationOverrides));

        return LostPet::factory()->create(array_merge([
            'status' => PostStatus::ACTIVE->value,
            'privacy_level' => 1,
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'location_id' => $location->id,
        ], $overrides));
    }

    public function test_index_returns_public_active_posts(): void
    {
        $lost = $this->publicLostPet();

        $this->getJson('/api/v1/pets')
            ->assertOk()
            ->assertJsonPath('data.0.id', $lost->petable_id)
            ->assertJsonPath('data.0.type', 'lost')
            ->assertJsonPath('data.0.status', 'active')
            ->assertJsonPath('data.0.species', 'dog')
            ->assertJsonPath('data.0.contact', null);
    }

    public function test_every_privacy_level_is_listed_and_none_carries_contact(): void
    {
        $this->publicLostPet(['privacy_level' => 2]);
        $this->publicLostPet(['privacy_level' => 3]);

        $this->getJson('/api/v1/pets')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.contact', null)
            ->assertJsonPath('data.1.contact', null);
    }

    public function test_index_excludes_non_active_or_reunited_statuses(): void
    {
        $this->publicLostPet(['status' => PostStatus::EXPIRED->value]);
        $this->publicLostPet(['status' => PostStatus::DECEASED->value]);
        $reunited = $this->publicLostPet(['status' => PostStatus::REUNITED->value]);

        $this->getJson('/api/v1/pets')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $reunited->petable_id)
            ->assertJsonPath('data.0.status', 'reunited');
    }

    public function test_response_never_exposes_contact_or_exact_coordinates(): void
    {
        $this->publicLostPet([], [], [
            'lat' => -34.921456,
            'lng' => -57.954389,
        ]);

        $response = $this->getJson('/api/v1/pets')->assertOk();

        $response->assertJsonPath('data.0.contact', null);
        $this->assertSame(-34.92, $response->json('data.0.location.lat'));
        $this->assertSame(-57.95, $response->json('data.0.location.lng'));

        $body = $response->getContent();
        $this->assertStringNotContainsString('-34.921456', $body);
        $this->assertStringNotContainsString('-57.954389', $body);
    }

    public function test_filter_by_type(): void
    {
        $this->publicLostPet();
        FoundPet::factory()->create([
            'status' => PostStatus::ACTIVE->value,
            'privacy_level' => 1,
            'location_id' => Location::factory()->create()->id,
        ]);

        $this->getJson('/api/v1/pets?type=found')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.type', 'found');
    }

    public function test_filter_by_species(): void
    {
        $this->publicLostPet([], ['species' => Species::DOG->value]);
        $this->publicLostPet([], ['species' => Species::CAT->value]);

        $this->getJson('/api/v1/pets?species=cat')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.species', 'cat');
    }

    public function test_filter_by_province(): void
    {
        $this->publicLostPet([], [], ['state' => 'Córdoba', 'city' => 'Córdoba']);
        $this->publicLostPet([], [], ['state' => 'Mendoza', 'city' => 'Mendoza']);

        $this->getJson('/api/v1/pets?province=Mendoza')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.location.province', 'Mendoza');
    }

    public function test_per_page_is_capped_at_50(): void
    {
        $this->getJson('/api/v1/pets?per_page=999')
            ->assertStatus(422);
    }

    public function test_invalid_type_is_rejected(): void
    {
        $this->getJson('/api/v1/pets?type=bogus')
            ->assertStatus(422);
    }

    public function test_show_returns_public_pet(): void
    {
        $lost = $this->publicLostPet();

        $this->getJson("/api/v1/pets/{$lost->petable_id}")
            ->assertOk()
            ->assertJsonPath('data.id', $lost->petable_id)
            ->assertJsonPath('data.contact', null);
    }

    public function test_show_hides_non_public_pet(): void
    {
        $lost = $this->publicLostPet(['status' => PostStatus::EXPIRED->value]);

        $this->getJson("/api/v1/pets/{$lost->petable_id}")
            ->assertStatus(404);
    }

    public function test_index_sets_public_cache_headers(): void
    {
        $this->publicLostPet();

        $response = $this->getJson('/api/v1/pets')->assertOk();

        $this->assertStringContainsString('max-age=120', $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('public', $response->headers->get('Cache-Control'));
    }

    public function test_meta_returns_vocabulary(): void
    {
        $this->getJson('/api/v1/meta')
            ->assertOk()
            ->assertJsonPath('types', PublicPetQueryService::TYPES)
            ->assertJsonPath('species', ['dog', 'cat'])
            ->assertJsonPath('per_page_max', 50)
            ->assertJsonStructure(['provinces']);
    }

    public function test_free_text_never_carries_contact(): void
    {
        $this->publicLostPet(['storytelling' => 'Avisar a familia@example.com'], ['description' => 'Muy mimoso. Llamar al 11 5555-1234 o escribir a @familia.perez']);

        $response = $this->getJson('/api/v1/pets')->assertOk();

        $this->assertSame('Muy mimoso. Llamar al [contacto oculto] o escribir a [contacto oculto]', $response->json('data.0.characteristics.description'));
        $this->assertStringNotContainsString('5555-1234', $response->getContent());
        $this->assertStringNotContainsString('familia@example.com', $response->getContent());
    }

    public function test_photo_is_a_public_shot_of_the_animal_never_a_poster(): void
    {
        config(['media-library.disk_name' => 'public']);
        $lost = $this->publicLostPet();
        $pet = $lost->petable;
        $poster = $this->attachPhoto($pet, MediaCategory::Poster);

        $this->getJson('/api/v1/pets/'.$pet->id)
            ->assertOk()
            ->assertJsonPath('data.photo', ['thumbnail' => null, 'full' => null, 'usage' => PublicPetQueryService::NO_PHOTO_USAGE]);

        $shot = $this->attachPhoto($pet, MediaCategory::PetPhoto);

        $photo = $this->getJson('/api/v1/pets/'.$pet->id)->assertOk()->json('data.photo');

        $this->assertStringContainsString(pathinfo($shot->file_name, PATHINFO_FILENAME), $photo['full']);
        $this->assertStringContainsString(pathinfo($shot->file_name, PATHINFO_FILENAME), $photo['thumbnail']);
        $this->assertStringNotContainsString(pathinfo($poster->file_name, PATHINFO_FILENAME), $photo['full'].$photo['thumbnail']);
        $this->assertSame(PublicPetQueryService::PHOTO_USAGE, $photo['usage']);
    }

    private function attachPhoto(Pet $pet, MediaCategory $category): Media
    {
        $image = imagecreatetruecolor(20, 20);
        ob_start();
        imagejpeg($image);
        $jpeg = (string) ob_get_clean();

        return $pet->addMediaFromString($jpeg)
            ->usingFileName('photo-'.uniqid().'.jpg')
            ->withCustomProperties([
                MediaClassification::KEY_CATEGORY => $category->value,
                MediaClassification::KEY_VISIBILITY => MediaVisibility::Everyone->value,
            ])
            ->toMediaCollection('photos');
    }
}
