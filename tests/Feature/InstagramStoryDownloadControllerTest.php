<?php

namespace Tests\Feature;

use App\Http\Controllers\InstagramStoryDownloadController;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\SeenPet;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(InstagramStoryDownloadController::class)]
class InstagramStoryDownloadControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_download_instagram_story_for_lost_pet(): void
    {
        $user = User::factory()->create();
        $lostPet = LostPet::factory()->create();
        $pet = $lostPet->petable;

        $response = $this->actingAs($user)->get(route('admin.pets.instagram-story-download', $pet));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'image/png');
        $this->assertStringContainsString('perdido', $response->headers->get('Content-Disposition'));
    }

    public function test_can_download_instagram_story_for_found_pet(): void
    {
        $user = User::factory()->create();
        $foundPet = FoundPet::factory()->create();
        $pet = $foundPet->petable;

        $response = $this->actingAs($user)->get(route('admin.pets.instagram-story-download', $pet));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'image/png');
        $this->assertStringContainsString('encontrado', $response->headers->get('Content-Disposition'));
    }

    public function test_can_download_instagram_story_for_seen_pet(): void
    {
        $user = User::factory()->create();
        $seenPet = SeenPet::factory()->create();
        $pet = $seenPet->petable;

        $response = $this->actingAs($user)->get(route('admin.pets.instagram-story-download', $pet));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'image/png');
        $this->assertStringContainsString('avistado', $response->headers->get('Content-Disposition'));
    }

    public function test_returns_404_for_pet_without_post(): void
    {
        $user = User::factory()->create();
        $pet = Pet::factory()->create();

        $response = $this->actingAs($user)->get(route('admin.pets.instagram-story-download', $pet));

        $response->assertStatus(404);
    }

    public function test_logs_activity_when_authenticated(): void
    {
        $user = User::factory()->create();
        $lostPet = LostPet::factory()->create();
        $pet = $lostPet->petable;

        $this->actingAs($user)
            ->get(route('admin.pets.instagram-story-download', $pet));

        $this->assertDatabaseHas('activity_log', [
            'subject_type' => Pet::class,
            'subject_id' => $pet->id,
            'causer_type' => User::class,
            'causer_id' => $user->id,
            'description' => 'descargó la imagen de Instagram Story (server-side)',
        ]);
    }

    public function test_filename_includes_pet_name_and_id(): void
    {
        $user = User::factory()->create();
        $lostPet = LostPet::factory()->create();
        $pet = $lostPet->petable;
        $pet->update(['name' => 'Firulais']);

        $response = $this->actingAs($user)->get(route('admin.pets.instagram-story-download', $pet));

        $response->assertStatus(200);
        $disposition = $response->headers->get('Content-Disposition');
        $this->assertStringContainsString('firulais', strtolower($disposition));
        $this->assertStringContainsString("mmn-{$pet->id}", $disposition);
    }

    public function test_image_has_correct_dimensions(): void
    {
        $user = User::factory()->create();
        $lostPet = LostPet::factory()->create();
        $pet = $lostPet->petable;

        $response = $this->actingAs($user)->get(route('admin.pets.instagram-story-download', $pet));

        $imageData = $response->getContent();
        $image = imagecreatefromstring($imageData);

        $this->assertEquals(1080, imagesx($image));
        $this->assertEquals(1920, imagesy($image));

        imagedestroy($image);
    }

    public function test_response_includes_cache_control_header(): void
    {
        $user = User::factory()->create();
        $lostPet = LostPet::factory()->create();
        $pet = $lostPet->petable;

        $response = $this->actingAs($user)->get(route('admin.pets.instagram-story-download', $pet));

        $response->assertStatus(200);
        $cacheControl = $response->headers->get('Cache-Control');
        $this->assertStringContainsString('public', $cacheControl);
        $this->assertStringContainsString('max-age=3600', $cacheControl);
    }
}
