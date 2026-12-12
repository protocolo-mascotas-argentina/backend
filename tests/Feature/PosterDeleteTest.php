<?php

namespace Tests\Feature;

use App\Http\Controllers\PosterStudioController;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\PosterImage;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(PosterStudioController::class)]
class PosterDeleteTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Permission::firstOrCreate(['name' => 'system']);
        Storage::fake('public');
        Storage::fake(config('media-library.disk_name'));
    }

    private function petWithPoster(?User $owner = null): array
    {
        $pet = Pet::factory()->create();
        LostPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'user_id' => $owner?->id ?? User::factory(),
        ]);

        $poster = PosterImage::factory()->create([
            'user_id' => $owner?->id,
            'square_path' => 'posters/test/square.jpg',
            'vertical_path' => 'posters/test/vertical.jpg',
            'disk' => 'public',
        ]);
        Storage::disk('public')->put($poster->square_path, 'sq');
        Storage::disk('public')->put($poster->vertical_path, 'vt');

        $story = $pet->addMedia(UploadedFile::fake()->image('historia.jpg', 1080, 1620))
            ->withCustomProperties(['poster_image_id' => $poster->id])
            ->toMediaCollection('poster_stories');

        $media = $pet->addMedia(UploadedFile::fake()->image('cartel.jpg', 1080, 1080))
            ->withCustomProperties(['poster_image_id' => $poster->id, 'story_url' => $story->getUrl()])
            ->toMediaCollection('posters');

        return [$pet, $media, $poster, $story];
    }

    public function test_owner_can_delete_poster(): void
    {
        $owner = User::factory()->create();
        [$pet, $media, $poster, $story] = $this->petWithPoster($owner);

        $this->actingAs($owner)
            ->deleteJson(route('pet.poster.delete', ['pet' => $pet, 'media' => $media->id]))
            ->assertOk()
            ->assertJsonPath('deleted', true);

        $this->assertDatabaseMissing('media', ['id' => $media->id]);
        $this->assertDatabaseMissing('media', ['id' => $story->id]);
        $this->assertDatabaseMissing('poster_images', ['id' => $poster->id]);
        $this->assertFalse(Storage::disk('public')->exists($poster->square_path));
        $this->assertFalse(Storage::disk('public')->exists($poster->vertical_path));
    }

    public function test_admin_can_delete_poster(): void
    {
        $admin = User::factory()->create();
        $admin->givePermissionTo('system');
        [$pet, $media] = $this->petWithPoster();

        $this->actingAs($admin)
            ->deleteJson(route('pet.poster.delete', ['pet' => $pet, 'media' => $media->id]))
            ->assertOk();

        $this->assertDatabaseMissing('media', ['id' => $media->id]);
    }

    public function test_guest_cannot_delete_poster(): void
    {
        [$pet, $media] = $this->petWithPoster();

        $this->deleteJson(route('pet.poster.delete', ['pet' => $pet, 'media' => $media->id]))
            ->assertUnauthorized();

        $this->assertDatabaseHas('media', ['id' => $media->id]);
    }

    public function test_non_owner_cannot_delete_poster(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        [$pet, $media] = $this->petWithPoster($owner);

        $this->actingAs($stranger)
            ->deleteJson(route('pet.poster.delete', ['pet' => $pet, 'media' => $media->id]))
            ->assertForbidden();

        $this->assertDatabaseHas('media', ['id' => $media->id]);
    }

    public function test_cannot_delete_media_from_another_pet(): void
    {
        $owner = User::factory()->create();
        [$petA] = $this->petWithPoster($owner);
        [, $mediaB] = $this->petWithPoster($owner);

        $this->actingAs($owner)
            ->deleteJson(route('pet.poster.delete', ['pet' => $petA, 'media' => $mediaB->id]))
            ->assertNotFound();

        $this->assertDatabaseHas('media', ['id' => $mediaB->id]);
    }
}
