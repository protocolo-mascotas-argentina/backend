<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\PetThumbnailRegenerateController;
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
use Spatie\Permission\Models\Role;
use Tests\TestCase;

#[CoversClass(PetThumbnailRegenerateController::class)]
class PetThumbnailRegenerateControllerTest extends TestCase
{
    use DatabaseTransactions;

    private function createPetWithLegacyPhoto(): array
    {
        $pet = Pet::factory()->create();

        $lostPet = LostPet::factory()->create([
            'user_id' => User::factory()->create()->id,
            'contact_id' => Contact::factory()->create()->id,
            'location_id' => Location::factory()->create()->id,
            'petable_id' => $pet->id,
            'status' => PostStatus::ACTIVE->value,
        ]);

        $dirPath = 'public/uploads/'.$lostPet->token;

        Storage::makeDirectory($dirPath);
        Storage::put($dirPath.'/original_photo.jpg', $this->createMinimalJpeg());

        return compact('pet', 'dirPath');
    }

    private function createAdmin(): User
    {
        Role::findOrCreate('admin');

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        return $admin;
    }

    private function createMinimalJpeg(int $red = 255, int $green = 0, int $blue = 0): string
    {
        $image = imagecreatetruecolor(200, 200);
        imagefill($image, 0, 0, imagecolorallocate($image, $red, $green, $blue));

        ob_start();
        imagejpeg($image, null, 85);
        $content = ob_get_clean();

        imagedestroy($image);

        return $content;
    }

    public function test_admin_can_regenerate_thumbnails(): void
    {
        ['pet' => $pet, 'dirPath' => $dirPath] = $this->createPetWithLegacyPhoto();
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin)->post(route('pets.regenerate-thumbnails', $pet));

        $response->assertRedirect();
        $response->assertSessionHas('success');
        Storage::assertExists($dirPath.'/thumb.jpg');
        Storage::assertExists($dirPath.'/optimized.jpg');
        Storage::assertExists($dirPath.'/xsmall_thumb.jpg');

        $pet->refresh()->clearMediaCollection('photos');
        Storage::deleteDirectory($dirPath);
    }

    public function test_all_source_photos_are_imported_into_media_collection(): void
    {
        ['pet' => $pet, 'dirPath' => $dirPath] = $this->createPetWithLegacyPhoto();
        Storage::put($dirPath.'/photo_2_1764894563.jpg', $this->createMinimalJpeg(0, 255, 0));
        Storage::put($dirPath.'/photo_3_1764894563.jpg', $this->createMinimalJpeg(0, 0, 255));
        $admin = $this->createAdmin();

        $this->actingAs($admin)->post(route('pets.regenerate-thumbnails', $pet));

        $this->assertCount(3, $pet->refresh()->getMedia('photos'));

        $pet->clearMediaCollection('photos');
        Storage::deleteDirectory($dirPath);
    }

    public function test_previous_media_is_discarded_before_regenerating(): void
    {
        ['pet' => $pet, 'dirPath' => $dirPath] = $this->createPetWithLegacyPhoto();
        $pet->addMediaFromString($this->createMinimalJpeg())
            ->usingFileName('stale.jpg')
            ->toMediaCollection('photos');
        $admin = $this->createAdmin();

        $this->actingAs($admin)->post(route('pets.regenerate-thumbnails', $pet));

        $media = $pet->refresh()->getMedia('photos');
        $this->assertCount(1, $media);
        $this->assertNotEquals('stale.jpg', $media->first()->file_name);

        $pet->clearMediaCollection('photos');
        Storage::deleteDirectory($dirPath);
    }

    public function test_activity_is_logged(): void
    {
        ['pet' => $pet, 'dirPath' => $dirPath] = $this->createPetWithLegacyPhoto();
        $admin = $this->createAdmin();

        $this->actingAs($admin)->post(route('pets.regenerate-thumbnails', $pet));

        $activity = Activity::query()
            ->where('subject_type', Pet::class)
            ->where('subject_id', $pet->id)
            ->where('description', 'regeneró miniaturas')
            ->first();

        $this->assertNotNull($activity);
        $this->assertEquals($admin->id, $activity->causer_id);

        $pet->refresh()->clearMediaCollection('photos');
        Storage::deleteDirectory($dirPath);
    }

    public function test_returns_error_when_no_source_image_exists(): void
    {
        ['pet' => $pet, 'dirPath' => $dirPath] = $this->createPetWithLegacyPhoto();
        $admin = $this->createAdmin();

        Storage::delete($dirPath.'/original_photo.jpg');

        $response = $this->actingAs($admin)->post(route('pets.regenerate-thumbnails', $pet));

        $response->assertRedirect();
        $response->assertSessionHasErrors('error');

        Storage::deleteDirectory($dirPath);
    }

    public function test_guest_is_redirected(): void
    {
        ['pet' => $pet, 'dirPath' => $dirPath] = $this->createPetWithLegacyPhoto();

        $response = $this->post(route('pets.regenerate-thumbnails', $pet));

        $response->assertRedirect(route('login'));

        Storage::deleteDirectory($dirPath);
    }
}
