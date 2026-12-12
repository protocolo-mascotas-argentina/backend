<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\PetPrimaryPhotoController;
use App\Models\Contact;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\User;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(PetPrimaryPhotoController::class)]
class PetPrimaryPhotoControllerTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        config(['media-library.disk_name' => 'public']);
    }

    private function createPetWithLegacyPhoto(): array
    {
        $user = User::factory()->create();
        $contact = Contact::factory()->create();
        $location = Location::factory()->create();

        $pet = Pet::factory()->create();

        $lostPet = LostPet::factory()->create([
            'user_id' => $user->id,
            'contact_id' => $contact->id,
            'location_id' => $location->id,
            'petable_id' => $pet->id,
            'status' => PostStatus::ACTIVE->value,
        ]);

        $eventId = $lostPet->token;
        $dirPath = 'public/uploads/'.$eventId;

        Storage::makeDirectory($dirPath);
        Storage::put($dirPath.'/original_photo.jpg', $this->createMinimalJpeg());
        Storage::put($dirPath.'/thumb.jpg', 'thumb-content');
        Storage::put($dirPath.'/optimized.jpg', 'optimized-content');

        return compact('user', 'pet', 'lostPet', 'eventId', 'dirPath');
    }

    private function createAuthorizedUser(): User
    {
        Permission::findOrCreate('set primary photo');

        $admin = User::factory()->create();
        $admin->givePermissionTo('set primary photo');

        return $admin;
    }

    /**
     * Create a minimal valid JPEG binary string.
     */
    private function createMinimalJpeg(): string
    {
        $image = imagecreatetruecolor(100, 100);
        $color = imagecolorallocate($image, 255, 0, 0);
        imagefill($image, 0, 0, $color);

        ob_start();
        imagejpeg($image, null, 85);
        $content = ob_get_clean();

        imagedestroy($image);

        return $content;
    }

    private function cleanUpMedia(Pet $pet, string $dirPath): void
    {
        $pet->clearMediaCollection('photos');

        Storage::deleteDirectory($dirPath);
    }

    public function test_authorized_user_can_set_primary_photo(): void
    {
        ['pet' => $pet, 'dirPath' => $dirPath] = $this->createPetWithLegacyPhoto();
        $admin = $this->createAuthorizedUser();

        $media = $pet->addMediaFromString($this->createMinimalJpeg())
            ->usingFileName('additional.jpg')
            ->toMediaCollection('photos');

        $response = $this->actingAs($admin)->postJson(
            route('admin.pets.set-primary-photo', $pet),
            ['media_id' => $media->id]
        );

        $response->assertOk();
        $response->assertJson(['message' => 'Foto principal actualizada correctamente.']);

        $this->cleanUpMedia($pet, $dirPath);
    }

    public function test_unauthorized_user_gets_403(): void
    {
        ['pet' => $pet, 'dirPath' => $dirPath] = $this->createPetWithLegacyPhoto();
        $user = User::factory()->create();

        $media = $pet->addMediaFromString($this->createMinimalJpeg())
            ->usingFileName('additional.jpg')
            ->toMediaCollection('photos');

        $response = $this->actingAs($user)->postJson(
            route('admin.pets.set-primary-photo', $pet),
            ['media_id' => $media->id]
        );

        $response->assertForbidden();

        $this->cleanUpMedia($pet, $dirPath);
    }

    public function test_guest_gets_redirected(): void
    {
        ['pet' => $pet, 'dirPath' => $dirPath] = $this->createPetWithLegacyPhoto();

        $response = $this->postJson(
            route('admin.pets.set-primary-photo', $pet),
            ['media_id' => 1]
        );

        $response->assertUnauthorized();

        Storage::deleteDirectory($dirPath);
    }

    public function test_invalid_media_id_returns_422(): void
    {
        ['pet' => $pet, 'dirPath' => $dirPath] = $this->createPetWithLegacyPhoto();
        $admin = $this->createAuthorizedUser();

        $response = $this->actingAs($admin)->postJson(
            route('admin.pets.set-primary-photo', $pet),
            ['media_id' => 99999]
        );

        $response->assertUnprocessable();

        Storage::deleteDirectory($dirPath);
    }

    public function test_media_from_different_pet_returns_422(): void
    {
        ['pet' => $pet, 'dirPath' => $dirPath] = $this->createPetWithLegacyPhoto();
        $admin = $this->createAuthorizedUser();

        $otherPet = Pet::factory()->create();
        $media = $otherPet->addMediaFromString($this->createMinimalJpeg())
            ->usingFileName('other.jpg')
            ->toMediaCollection('photos');

        $response = $this->actingAs($admin)->postJson(
            route('admin.pets.set-primary-photo', $pet),
            ['media_id' => $media->id]
        );

        $response->assertUnprocessable();
        $response->assertJson(['message' => 'La foto seleccionada no pertenece a esta mascota.']);

        $this->cleanUpMedia($pet, $dirPath);
        $otherPet->clearMediaCollection('photos');
    }

    public function test_selected_media_becomes_first_in_collection(): void
    {
        ['pet' => $pet, 'dirPath' => $dirPath] = $this->createPetWithLegacyPhoto();
        $admin = $this->createAuthorizedUser();

        $first = $pet->addMediaFromString($this->createMinimalJpeg())
            ->usingFileName('first.jpg')
            ->toMediaCollection('photos');
        $second = $pet->addMediaFromString($this->createMinimalJpeg())
            ->usingFileName('second.jpg')
            ->toMediaCollection('photos');

        $this->assertEquals($first->id, $pet->fresh()->getFirstMedia('photos')->id);

        $response = $this->actingAs($admin)->postJson(
            route('admin.pets.set-primary-photo', $pet),
            ['media_id' => $second->id]
        );

        $response->assertOk();
        $this->assertEquals($second->id, $pet->fresh()->getFirstMedia('photos')->id);

        $this->cleanUpMedia($pet, $dirPath);
    }

    public function test_pet_owner_without_permission_can_set_primary_photo(): void
    {
        ['pet' => $pet, 'lostPet' => $lostPet, 'dirPath' => $dirPath] = $this->createPetWithLegacyPhoto();

        $owner = User::find($lostPet->user_id);
        $this->assertFalse($owner->can('set primary photo'));

        $first = $pet->addMediaFromString($this->createMinimalJpeg())
            ->usingFileName('first.jpg')
            ->toMediaCollection('photos');
        $media = $pet->addMediaFromString($this->createMinimalJpeg())
            ->usingFileName('additional.jpg')
            ->toMediaCollection('photos');

        $this->assertEquals($first->id, $pet->fresh()->getFirstMedia('photos')->id);

        $response = $this->actingAs($owner)->postJson(
            route('admin.pets.set-primary-photo', $pet),
            ['media_id' => $media->id]
        );

        $response->assertOk();
        $this->assertEquals($media->id, $pet->fresh()->getFirstMedia('photos')->id);

        $this->cleanUpMedia($pet, $dirPath);
    }

    public function test_activity_is_logged(): void
    {
        ['pet' => $pet, 'dirPath' => $dirPath] = $this->createPetWithLegacyPhoto();
        $admin = $this->createAuthorizedUser();

        $media = $pet->addMediaFromString($this->createMinimalJpeg())
            ->usingFileName('additional.jpg')
            ->toMediaCollection('photos');

        $this->actingAs($admin)->postJson(
            route('admin.pets.set-primary-photo', $pet),
            ['media_id' => $media->id]
        );

        $activity = Activity::query()
            ->where('subject_type', Pet::class)
            ->where('subject_id', $pet->id)
            ->where('description', 'cambió la foto principal')
            ->first();

        $this->assertNotNull($activity);
        $this->assertEquals($admin->id, $activity->causer_id);
        $this->assertEquals($media->id, $activity->properties['media_id']);

        $this->cleanUpMedia($pet, $dirPath);
    }

    public function test_media_id_is_required(): void
    {
        ['pet' => $pet, 'dirPath' => $dirPath] = $this->createPetWithLegacyPhoto();
        $admin = $this->createAuthorizedUser();

        $response = $this->actingAs($admin)->postJson(
            route('admin.pets.set-primary-photo', $pet),
            []
        );

        $response->assertUnprocessable();
        $response->assertJsonValidationErrors('media_id');

        Storage::deleteDirectory($dirPath);
    }

    public function test_works_without_legacy_directory(): void
    {
        ['pet' => $pet, 'dirPath' => $dirPath] = $this->createPetWithLegacyPhoto();
        $admin = $this->createAuthorizedUser();

        // Remove the legacy directory to simulate a media-only pet
        Storage::deleteDirectory($dirPath);
        Storage::assertMissing($dirPath);

        $media = $pet->addMediaFromString($this->createMinimalJpeg())
            ->usingFileName('additional.jpg')
            ->toMediaCollection('photos');

        $response = $this->actingAs($admin)->postJson(
            route('admin.pets.set-primary-photo', $pet),
            ['media_id' => $media->id]
        );

        $response->assertOk();
        $this->assertEquals($media->id, $pet->fresh()->getFirstMedia('photos')->id);

        $this->cleanUpMedia($pet, $dirPath);
    }
}
