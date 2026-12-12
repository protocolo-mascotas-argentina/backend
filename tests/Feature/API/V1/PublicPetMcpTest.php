<?php

namespace Tests\Feature\API\V1;

use App\Enums\MediaCategory;
use App\Enums\MediaVisibility;
use App\Mcp\Servers\PublicPetServer;
use App\Mcp\Tools\GetPetTool;
use App\Mcp\Tools\ListVocabularyTool;
use App\Mcp\Tools\SearchPetsTool;
use App\Models\Contact;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\Pet;
use App\Services\Media\MediaClassification;
use App\Services\PublicApi\PublicPetQueryService;
use App\Utils\Enums\Gender;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Species;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Tests\TestCase;

#[CoversClass(PublicPetServer::class)]
#[CoversClass(SearchPetsTool::class)]
#[CoversClass(GetPetTool::class)]
#[CoversClass(ListVocabularyTool::class)]
class PublicPetMcpTest extends TestCase
{
    use RefreshDatabase;

    private function publicLostPet(array $overrides = []): LostPet
    {
        $pet = Pet::factory()->create([
            'species' => Species::DOG->value,
            'gender' => Gender::MALE->value,
            'name' => 'Firulais',
        ]);

        $contact = Contact::factory()->create(['mobile' => '1155550199']);

        $location = Location::factory()->create([
            'state' => 'Buenos Aires',
            'city' => 'La Plata',
            'lat' => -34.921456,
            'lng' => -57.954389,
        ]);

        return LostPet::factory()->create(array_merge([
            'status' => PostStatus::ACTIVE->value,
            'privacy_level' => 1,
            'pet_name' => 'Firulais',
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'contact_id' => $contact->id,
            'location_id' => $location->id,
        ], $overrides));
    }

    public function test_list_vocabulary_returns_filter_values(): void
    {
        PublicPetServer::tool(ListVocabularyTool::class, [])
            ->assertOk()
            ->assertSee('Posts of pets their family is looking for')
            ->assertSee('Buenos Aires');
    }

    public function test_search_pets_returns_public_posts(): void
    {
        $this->publicLostPet();

        PublicPetServer::tool(SearchPetsTool::class, ['type' => 'lost'])
            ->assertOk()
            ->assertSee('Firulais')
            ->assertSee('La Plata');
    }

    public function test_search_pets_excludes_non_public_posts(): void
    {
        $this->publicLostPet(['status' => PostStatus::EXPIRED->value]);

        PublicPetServer::tool(SearchPetsTool::class, [])
            ->assertOk()
            ->assertDontSee('Firulais');
    }

    public function test_the_privacy_level_only_hides_contact(): void
    {
        $post = $this->publicLostPet(['privacy_level' => 3]);

        PublicPetServer::tool(SearchPetsTool::class, ['type' => 'lost'])
            ->assertOk()
            ->assertSee('Firulais');

        PublicPetServer::tool(GetPetTool::class, ['id' => $post->petable_id])
            ->assertOk()
            ->assertSee('Firulais')
            ->assertDontSee('1155550199');
    }

    public function test_search_pets_rejects_invalid_type(): void
    {
        PublicPetServer::tool(SearchPetsTool::class, ['type' => 'bogus'])
            ->assertHasErrors();
    }

    public function test_get_pet_returns_public_pet_without_contact(): void
    {
        $post = $this->publicLostPet();

        PublicPetServer::tool(GetPetTool::class, ['id' => $post->petable_id])
            ->assertOk()
            ->assertSee('Firulais')
            ->assertDontSee('1155550199')
            ->assertDontSee('-34.921456');
    }

    public function test_get_pet_includes_tags(): void
    {
        $post = $this->publicLostPet();
        $post->petable->syncTags(['collar rojo', 'castrado']);

        PublicPetServer::tool(GetPetTool::class, ['id' => $post->petable_id])
            ->assertOk()
            ->assertSee('collar rojo')
            ->assertSee('castrado');
    }

    public function test_get_pet_errors_for_non_public_pet(): void
    {
        $post = $this->publicLostPet(['status' => PostStatus::EXPIRED->value]);

        PublicPetServer::tool(GetPetTool::class, ['id' => $post->petable_id])
            ->assertHasErrors();
    }

    public function test_get_pet_errors_for_missing_pet(): void
    {
        PublicPetServer::tool(GetPetTool::class, ['id' => 999999])
            ->assertHasErrors();
    }

    public function test_get_pet_attaches_the_animals_own_photo_and_never_a_poster(): void
    {
        config(['media-library.disk_name' => 'public']);
        $post = $this->publicLostPet();
        $poster = $this->attachPhoto($post->petable, MediaCategory::Poster);

        PublicPetServer::tool(GetPetTool::class, ['id' => $post->petable_id])
            ->assertOk()
            ->assertSee(PublicPetQueryService::NO_PHOTO_USAGE)
            ->assertDontSee('Photo of result')
            ->assertDontSee(base64_encode($this->thumbBytes($poster)));

        $shot = $this->attachPhoto($post->petable, MediaCategory::PetPhoto);

        PublicPetServer::tool(GetPetTool::class, ['id' => $post->petable_id])
            ->assertOk()
            ->assertSee('Photo of result 1: Firulais')
            ->assertSee(PublicPetQueryService::PHOTO_USAGE)
            ->assertSee(base64_encode($this->thumbBytes($shot)));
    }

    private function attachPhoto(Pet $pet, MediaCategory $category): Media
    {
        $image = imagecreatetruecolor(40, 40);
        imagefill($image, 0, 0, imagecolorallocate($image, random_int(0, 255), random_int(0, 255), random_int(0, 255)));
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

    private function thumbBytes(Media $media): string
    {
        return (string) Storage::disk($media->conversions_disk ?: $media->disk)->get($media->getPathRelativeToRoot('thumb'));
    }
}
