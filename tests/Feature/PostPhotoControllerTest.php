<?php

namespace Tests\Feature;

use App\Http\Controllers\PostPhotoController;
use App\Models\Contact;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\User;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(PostPhotoController::class)]
class PostPhotoControllerTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        config(['media-library.disk_name' => 'public']);
    }

    /**
     * @return array{user: User, pet: Pet}
     */
    private function createOwnedPet(): array
    {
        $user = User::factory()->create();
        $pet = Pet::factory()->create();

        LostPet::factory()->create([
            'user_id' => $user->id,
            'contact_id' => Contact::factory()->create()->id,
            'location_id' => Location::factory()->create()->id,
            'petable_id' => $pet->id,
            'status' => PostStatus::ACTIVE->value,
        ]);

        return compact('user', 'pet');
    }

    public function test_owner_can_upload_a_photo_at_the_configured_size_limit(): void
    {
        ['user' => $user, 'pet' => $pet] = $this->createOwnedPet();

        $response = $this->actingAs($user)->postJson(
            route('pets.upload-images', ['pet' => $pet->id]),
            [
                'image' => UploadedFile::fake()->image('frente.jpg')->size(
                    (int) config('biz.form_photos.max_size_mb') * 1024
                ),
                'slot' => 'frente',
            ]
        );

        $response->assertOk();
        $response->assertJsonStructure(['url', 'thumb_url']);
        $this->assertSame(1, $pet->refresh()->media()->count());
    }

    public function test_upload_is_rejected_above_the_configured_size_limit(): void
    {
        ['user' => $user, 'pet' => $pet] = $this->createOwnedPet();

        $response = $this->actingAs($user)->postJson(
            route('pets.upload-images', ['pet' => $pet->id]),
            [
                'image' => UploadedFile::fake()->image('frente.jpg')->size(
                    ((int) config('biz.form_photos.max_size_mb') * 1024) + 1024
                ),
                'slot' => 'frente',
            ]
        );

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('image');
        $this->assertSame(0, $pet->refresh()->media()->count());
    }
}
