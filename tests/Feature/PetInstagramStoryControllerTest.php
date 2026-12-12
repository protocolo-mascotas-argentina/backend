<?php

namespace Tests\Feature;

use App\Http\Controllers\PetInstagramStoryController;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\SeenPet;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(PetInstagramStoryController::class)]
class PetInstagramStoryControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_access_instagram_story_page_for_lost_pet(): void
    {
        $user = User::factory()->create();
        $lostPet = LostPet::factory()->create();
        $pet = $lostPet->petable;

        $response = $this->actingAs($user)->get(route('admin.pets.instagram-story', $pet));

        $response->assertStatus(200);
        $response->assertSee('Instagram Story');
        $response->assertSee($pet->name);
        $response->assertSee('BUSCAMOS A');
    }

    public function test_can_access_instagram_story_for_found_pet(): void
    {
        $user = User::factory()->create();
        $foundPet = FoundPet::factory()->create();
        $pet = $foundPet->petable;

        $response = $this->actingAs($user)->get(route('admin.pets.instagram-story', $pet));

        $response->assertStatus(200);
        $response->assertSee('Instagram Story');
        $response->assertSee($pet->name);
        $response->assertSee('ENCONTRAMOS A');
    }

    public function test_can_access_instagram_story_for_seen_pet(): void
    {
        $user = User::factory()->create();
        $seenPet = SeenPet::factory()->create();
        $pet = $seenPet->petable;

        $response = $this->actingAs($user)->get(route('admin.pets.instagram-story', $pet));

        $response->assertStatus(200);
        $response->assertSee('Instagram Story');
        $response->assertSee($pet->name);
        $response->assertSee('AVISTADO');
    }

    public function test_returns_404_for_pet_without_post(): void
    {
        $user = User::factory()->create();
        $pet = Pet::factory()->create();

        $response = $this->actingAs($user)->get(route('admin.pets.instagram-story', $pet));

        $response->assertStatus(404);
    }

    public function test_displays_correct_pet_information(): void
    {
        $user = User::factory()->create();
        $lostPet = LostPet::factory()->create();
        $pet = $lostPet->petable;
        $pet->update(['name' => 'Firulais']);

        $response = $this->actingAs($user)->get(route('admin.pets.instagram-story', $pet));

        $response->assertStatus(200);
        $response->assertSee('Firulais');
        $response->assertSee($lostPet->location->zone);
        $response->assertSee('MMN');
    }

    public function test_displays_gender_emoji(): void
    {
        $user = User::factory()->create();
        $lostPet = LostPet::factory()->create();
        $pet = $lostPet->petable;
        $genderEmoji = $pet->getGenderEmoji();

        $response = $this->actingAs($user)->get(route('admin.pets.instagram-story', $pet));

        $response->assertStatus(200);
        $response->assertSee($genderEmoji, false);
    }

    public function test_displays_download_button(): void
    {
        $user = User::factory()->create();
        $lostPet = LostPet::factory()->create();
        $pet = $lostPet->petable;

        $response = $this->actingAs($user)->get(route('admin.pets.instagram-story', $pet));

        $response->assertStatus(200);
        $response->assertSee('Descargar Imagen para Instagram');
        $response->assertSee('admin.pets.instagram-story-download');
    }

    public function test_displays_instructions(): void
    {
        $user = User::factory()->create();
        $lostPet = LostPet::factory()->create();
        $pet = $lostPet->petable;

        $response = $this->actingAs($user)->get(route('admin.pets.instagram-story', $pet));

        $response->assertStatus(200);
        $response->assertSee('Cómo compartir en Instagram');
        $response->assertSee('1080x1920px');
        $response->assertSee('Seleccioná la imagen que descargaste de tu galería');
        $response->assertDontSee('misionmascota.argentina');
    }

    public function test_logs_activity_when_authenticated(): void
    {
        $user = User::factory()->create();
        $lostPet = LostPet::factory()->create();
        $pet = $lostPet->petable;

        $this->actingAs($user)
            ->get(route('admin.pets.instagram-story', $pet));

        $this->assertDatabaseHas('activity_log', [
            'subject_type' => Pet::class,
            'subject_id' => $pet->id,
            'causer_type' => User::class,
            'causer_id' => $user->id,
            'description' => 'visitó la página de Instagram Story',
        ]);
    }

    public function test_displays_preview_information(): void
    {
        $user = User::factory()->create();
        $lostPet = LostPet::factory()->create();
        $pet = $lostPet->petable;

        $response = $this->actingAs($user)->get(route('admin.pets.instagram-story', $pet));

        $response->assertStatus(200);
        $response->assertSee('Vista previa de la información');
        $response->assertSee($pet->name);
        $response->assertSee($lostPet->location->zone);
    }
}
