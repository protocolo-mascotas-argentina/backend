<?php

namespace Tests\Feature\API\V1;

use App\Actions\BuildPetStructuredData;
use App\Models\Contact;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\Pet;
use App\Utils\Enums\Gender;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Species;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(BuildPetStructuredData::class)]
class PetStructuredDataTest extends TestCase
{
    use RefreshDatabase;

    private function publicLostPet(array $overrides = []): LostPet
    {
        $pet = Pet::factory()->create([
            'species' => Species::DOG->value,
            'gender' => Gender::MALE->value,
            'name' => 'Firulais',
            'breed' => 'Labrador',
        ]);

        $contact = Contact::factory()->create([
            'mobile' => '1155550199',
        ]);

        $location = Location::factory()->create([
            'state' => 'Buenos Aires',
            'city' => 'La Plata',
            'lat' => -34.921456,
            'lng' => -57.954389,
        ]);

        return LostPet::factory()->create(array_merge([
            'status' => PostStatus::ACTIVE->value,
            'privacy_level' => 1,
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'contact_id' => $contact->id,
            'location_id' => $location->id,
        ], $overrides));
    }

    public function test_builds_article_structured_data_for_public_post(): void
    {
        $post = $this->publicLostPet();

        $data = app(BuildPetStructuredData::class)->build($post);

        $this->assertSame('https://schema.org', $data['@context']);
        $this->assertSame('Article', $data['@type']);
        $this->assertSame('Firulais', $data['about']['name']);
        $this->assertSame('es-AR', $data['inLanguage']);
        $this->assertSame('AR', $data['contentLocation']['address']['addressCountry']);
        $this->assertSame('La Plata', $data['contentLocation']['address']['addressLocality']);
    }

    public function test_coordinates_are_fuzzed(): void
    {
        $post = $this->publicLostPet();

        $data = app(BuildPetStructuredData::class)->build($post);

        $this->assertSame(-34.92, $data['contentLocation']['geo']['latitude']);
        $this->assertSame(-57.95, $data['contentLocation']['geo']['longitude']);
    }

    public function test_never_contains_contact_details(): void
    {
        $post = $this->publicLostPet();

        $json = app(BuildPetStructuredData::class)->toJson($post);

        $this->assertNotNull($json);
        $this->assertStringNotContainsString('1155550199', $json);
        $this->assertStringNotContainsString('-34.921456', $json);
    }

    public function test_a_post_hiding_its_contact_still_describes_the_pet(): void
    {
        $post = $this->publicLostPet(['privacy_level' => 3]);

        $this->assertSame('Article', app(BuildPetStructuredData::class)->build($post)['@type']);
    }

    public function test_returns_null_for_non_active_or_reunited_status(): void
    {
        $post = $this->publicLostPet(['status' => PostStatus::EXPIRED->value]);

        $this->assertNull(app(BuildPetStructuredData::class)->build($post));
    }

    public function test_profile_page_embeds_json_ld(): void
    {
        $post = $this->publicLostPet();

        $this->get(route('pet.profile', $post->petable_id))
            ->assertOk()
            ->assertSee('application/ld+json', false)
            ->assertSee('"@type":"Article"', false);
    }
}
