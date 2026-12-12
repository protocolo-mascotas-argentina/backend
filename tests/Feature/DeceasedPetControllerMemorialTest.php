<?php

namespace Tests\Feature;

use App\Models\LostPet;
use App\Models\Pet;
use App\Utils\Enums\Gender;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(\App\Http\Controllers\DeceasedPetController::class)]
class DeceasedPetControllerMemorialTest extends TestCase
{
    use DatabaseTransactions;

    public function test_memorial_page_displays_for_deceased_pet(): void
    {
        $pet = Pet::factory()->create([
            'name' => 'Luna',
            'breed' => 'Labrador',
            'gender' => Gender::FEMALE->value,
            'coat_color_1' => '#000000',
            'coat_color_2' => '#FFFFFF',
            'coat_color_3' => null,
        ]);

        $lostPet = LostPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'status' => PostStatus::DECEASED->value,
        ]);

        $pet->lostPet()->save($lostPet);

        $response = $this->get(route('pet.memorial', $pet));

        $response->assertOk();
        $response->assertSee('Luna');
        $response->assertSee('Cruzó el Arcoíris');
        $response->assertSee('MMN '.$pet->id);
        $response->assertSee('Labrador');
    }

    public function test_memorial_page_returns_404_for_non_deceased_pet(): void
    {
        $pet = Pet::factory()->create([
            'name' => 'Max',
        ]);

        $lostPet = LostPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'status' => PostStatus::ACTIVE->value,
        ]);

        $pet->lostPet()->save($lostPet);

        $response = $this->get(route('pet.memorial', $pet));

        $response->assertNotFound();
    }

    public function test_memorial_page_returns_404_for_pet_without_post(): void
    {
        $pet = Pet::factory()->create([
            'name' => 'Buddy',
        ]);

        $response = $this->get(route('pet.memorial', $pet));

        $response->assertNotFound();
    }

    public function test_memorial_page_shows_pet_colors(): void
    {
        $pet = Pet::factory()->create([
            'name' => 'Rocky',
            'coat_color_1' => '#FF0000',
            'coat_color_2' => '#00FF00',
            'coat_color_3' => '#0000FF',
        ]);

        $lostPet = LostPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'status' => PostStatus::DECEASED->value,
        ]);

        $pet->lostPet()->save($lostPet);

        $response = $this->get(route('pet.memorial', $pet));

        $response->assertOk();
        $response->assertSee('#FF0000', false);
        $response->assertSee('#00FF00', false);
        $response->assertSee('#0000FF', false);
    }

    public function test_memorial_page_shows_gender(): void
    {
        $pet = Pet::factory()->create([
            'name' => 'Bella',
            'gender' => Gender::FEMALE->value,
        ]);

        $lostPet = LostPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'status' => PostStatus::DECEASED->value,
        ]);

        $pet->lostPet()->save($lostPet);

        $response = $this->get(route('pet.memorial', $pet));

        $response->assertOk();
        $response->assertSee('Sexo');
    }

    public function test_memorial_page_shows_memorial_message(): void
    {
        $pet = Pet::factory()->create([
            'name' => 'Charlie',
        ]);

        $lostPet = LostPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'status' => PostStatus::DECEASED->value,
        ]);

        $pet->lostPet()->save($lostPet);

        $response = $this->get(route('pet.memorial', $pet));

        $response->assertOk();
        $response->assertSee('Hasta que nos volvamos a encontrar al otro lado del arcoíris');
        $response->assertSee('donde no hay dolor, solo amor infinito');
    }

    public function test_memorial_page_has_back_button(): void
    {
        $pet = Pet::factory()->create([
            'name' => 'Daisy',
        ]);

        $lostPet = LostPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'status' => PostStatus::DECEASED->value,
        ]);

        $pet->lostPet()->save($lostPet);

        $response = $this->get(route('pet.memorial', $pet));

        $response->assertOk();
        $response->assertSee('Volver al inicio');
        $response->assertSee(url('/'), false);
    }

    public function test_profile_page_shows_memorial_link_for_deceased_pet(): void
    {
        $pet = Pet::factory()->create([
            'name' => 'Shadow',
        ]);

        $lostPet = LostPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'status' => PostStatus::DECEASED->value,
        ]);

        $pet->lostPet()->save($lostPet);

        // Verify the data is correct
        $pet->refresh();
        $this->assertNotNull($pet->lostPet);
        $this->assertEquals(PostStatus::DECEASED->value, $pet->lostPet->status);

        $response = $this->get(route('pet.profile', $pet));

        $response->assertOk();
        $response->assertSee('Ver página memorial');
    }

    public function test_profile_page_does_not_show_memorial_link_for_active_pet(): void
    {
        $pet = Pet::factory()->create([
            'name' => 'Lucky',
        ]);

        $lostPet = LostPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'status' => PostStatus::ACTIVE->value,
        ]);

        $pet->lostPet()->save($lostPet);

        $response = $this->get(route('pet.profile', $pet));

        $response->assertOk();
        $response->assertDontSee('Ver página memorial');
    }
}
