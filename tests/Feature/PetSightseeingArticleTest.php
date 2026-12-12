<?php

namespace Tests\Feature;

use App\Models\Location;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\PetSightseeing;
use App\Models\SeenPet;
use App\Utils\Enums\Gender;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Species;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversNothing;
use Tests\TestCase;

#[CoversNothing]
class PetSightseeingArticleTest extends TestCase
{
    use RefreshDatabase;

    private function createSightseeing(): PetSightseeing
    {
        $lostLocation = Location::factory()->create([
            'zone' => 'Palermo',
            'postal_code' => '1425',
            'state' => 'Buenos Aires',
        ]);

        $seenLocation = Location::factory()->create([
            'zone' => 'Villa Crespo',
            'postal_code' => '1414',
            'city' => 'CABA',
            'state' => 'Buenos Aires',
        ]);

        $lostPet = Pet::factory()->create([
            'species' => Species::DOG->value,
            'gender' => Gender::MALE->value,
        ]);

        $seenPet = Pet::factory()->create([
            'species' => Species::DOG->value,
            'gender' => Gender::MALE->value,
        ]);

        $lostPost = LostPet::factory()->create([
            'species' => Species::DOG->value,
            'gender' => Gender::MALE->value,
            'lost_at' => now()->subDays(5),
            'status' => PostStatus::ACTIVE->value,
            'location_id' => $lostLocation->id,
            'petable_id' => $lostPet->id,
            'petable_type' => Pet::class,
        ]);

        $seenPost = SeenPet::factory()->create([
            'species' => Species::DOG->value,
            'gender' => Gender::MALE->value,
            'seen_at' => now()->subDays(3),
            'status' => PostStatus::ACTIVE->value,
            'location_id' => $seenLocation->id,
            'petable_id' => $seenPet->id,
            'petable_type' => Pet::class,
        ]);

        return PetSightseeing::create([
            'lost_pet_id' => $lostPost->id,
            'seen_pet_id' => $seenPost->id,
            'match' => 85,
            'score' => 42,
            'distance' => 2.5,
            'votes_balance' => 0,
            'version' => 1,
        ]);
    }

    public function test_sightseeing_index_displays_seen_pet_zone(): void
    {
        $sightseeing = $this->createSightseeing();

        config(['biz.match-treshold' => 80]);

        $response = $this->get(route('pet.sightseeings.index'));

        $response->assertStatus(200);
        $response->assertSee('Villa Crespo (1414), CABA, Buenos Aires');
        $response->assertSee('Zona avistado:');
    }

    public function test_the_sightseeing_report_shows_its_reference_and_both_pet_ones(): void
    {
        $sightseeing = $this->createSightseeing();

        $response = $this->get(route('pet.sightseeings.show', $sightseeing));

        $response->assertStatus(200);
        $response->assertSee('Similitud '.$sightseeing->reference());
        $response->assertSee($sightseeing->lostPet->petable->reference());
        $response->assertSee($sightseeing->seenPet->petable->reference());
    }

    public function test_the_sightseeing_list_shows_the_reference_of_each_pair(): void
    {
        $sightseeing = $this->createSightseeing();

        config(['biz.match-treshold' => 80]);

        $this->get(route('pet.sightseeings.index'))
            ->assertStatus(200)
            ->assertSee($sightseeing->reference());
    }

    public function test_sightseeing_index_displays_whatsapp_button_when_configured(): void
    {
        $this->createSightseeing();

        config([
            'biz.match-treshold' => 80,
            'biz.whatsapp_support_phone' => '5491199998888',
        ]);

        $response = $this->get(route('pet.sightseeings.index'));

        $response->assertStatus(200);
        $response->assertSee('Quiero ayudar');
        $response->assertSee('Enviar WhatsApp');
        $response->assertSee('wa.me/5491199998888');
    }

    public function test_sightseeing_index_hides_whatsapp_button_when_not_configured(): void
    {
        $this->createSightseeing();

        config([
            'biz.match-treshold' => 80,
            'biz.whatsapp_support_phone' => '',
        ]);

        $response = $this->get(route('pet.sightseeings.index'));

        $response->assertStatus(200);
        $response->assertDontSee('Quiero ayudar');
    }

    public function test_sightseeing_show_has_seo_meta_tags(): void
    {
        $sightseeing = $this->createSightseeing();

        $response = $this->get(route('pet.sightseeings.show', $sightseeing));

        $lostPetName = $sightseeing->lostPet->pet_name;

        $lostPetId = $sightseeing->lostPet->petable->id;

        $response->assertStatus(200);
        $response->assertSee("Ayudanos a retener a {$lostPetName}, posiblemente avistado por Villa Crespo (1414), CABA, Buenos Aires", false);
        $response->assertSee("(MMN{$lostPetId}) fue posiblemente avistado en la calle", false);
        $sightseeing->refresh();
        $response->assertSee($sightseeing->distance.' km de donde se', false);
        $response->assertSee('Contactanos si pod', false);
        $response->assertSee('para retenerlo', false);
    }

    public function test_sightseeing_show_seo_fallback_title_without_zone(): void
    {
        $lostPet = Pet::factory()->create([
            'species' => Species::DOG->value,
            'gender' => Gender::MALE->value,
        ]);

        $seenPet = Pet::factory()->create([
            'species' => Species::DOG->value,
            'gender' => Gender::MALE->value,
        ]);

        $lostPost = LostPet::factory()->create([
            'species' => Species::DOG->value,
            'gender' => Gender::MALE->value,
            'lost_at' => now()->subDays(5),
            'status' => PostStatus::ACTIVE->value,
            'location_id' => Location::factory()->create()->id,
            'petable_id' => $lostPet->id,
            'petable_type' => Pet::class,
        ]);

        $seenPost = SeenPet::factory()->create([
            'species' => Species::DOG->value,
            'gender' => Gender::MALE->value,
            'seen_at' => now()->subDays(3),
            'status' => PostStatus::ACTIVE->value,
            'location_id' => Location::factory()->create([
                'zone' => '',
                'postal_code' => '',
                'state' => '',
                'city' => '',
            ])->id,
            'petable_id' => $seenPet->id,
            'petable_type' => Pet::class,
        ]);

        $sightseeing = PetSightseeing::create([
            'lost_pet_id' => $lostPost->id,
            'seen_pet_id' => $seenPost->id,
            'match' => 75,
            'score' => 30,
            'distance' => 3.0,
            'votes_balance' => 0,
            'version' => 1,
        ]);

        $lostPetName = $sightseeing->lostPet->pet_name;

        $response = $this->get(route('pet.sightseeings.show', $sightseeing));

        $response->assertStatus(200);
        $response->assertSee("Ayudanos a retener a {$lostPetName}, posiblemente avistado en la calle", false);
        $response->assertDontSee('Zona del avistaje:', false);
    }

    public function test_sightseeing_show_seo_includes_breed_and_female_pronoun(): void
    {
        $lostLocation = Location::factory()->create();

        $seenLocation = Location::factory()->create([
            'zone' => 'Flores',
            'postal_code' => '1406',
            'state' => 'Buenos Aires',
        ]);

        $lostPet = Pet::factory()->create([
            'species' => Species::DOG->value,
            'gender' => Gender::FEMALE->value,
            'breed' => 'Labrador',
        ]);

        $seenPet = Pet::factory()->create([
            'species' => Species::DOG->value,
            'gender' => Gender::FEMALE->value,
        ]);

        $lostPost = LostPet::factory()->create([
            'species' => Species::DOG->value,
            'gender' => Gender::FEMALE->value,
            'lost_at' => now()->subDays(5),
            'status' => PostStatus::ACTIVE->value,
            'location_id' => $lostLocation->id,
            'petable_id' => $lostPet->id,
            'petable_type' => Pet::class,
        ]);

        $seenPost = SeenPet::factory()->create([
            'species' => Species::DOG->value,
            'gender' => Gender::FEMALE->value,
            'seen_at' => now()->subDays(3),
            'status' => PostStatus::ACTIVE->value,
            'location_id' => $seenLocation->id,
            'petable_id' => $seenPet->id,
            'petable_type' => Pet::class,
        ]);

        $sightseeing = PetSightseeing::create([
            'lost_pet_id' => $lostPost->id,
            'seen_pet_id' => $seenPost->id,
            'match' => 90,
            'score' => 50,
            'distance' => 1.0,
            'votes_balance' => 0,
            'version' => 1,
        ]);

        $response = $this->get(route('pet.sightseeings.show', $sightseeing));

        $lostPetName = $sightseeing->lostPet->pet_name;

        $response->assertStatus(200);
        $response->assertSee('Raza: Labrador', false);
        $response->assertSee('Flores (1406), Buenos Aires', false);
        $response->assertSee('para retenerla', false);
    }

    public function test_sightseeing_show_renders_fade_carousel(): void
    {
        $sightseeing = $this->createSightseeing();

        $response = $this->get(route('pet.sightseeings.show', $sightseeing));

        $response->assertStatus(200);
        $response->assertSee('fadeCarousel', false);
        $response->assertSee('transition-opacity duration-1000', false);
    }
}
