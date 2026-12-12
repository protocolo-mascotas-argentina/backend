<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\PetMediaRepairController;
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
use Spatie\Permission\Models\Role;
use Tests\TestCase;

#[CoversClass(PetMediaRepairController::class)]
class PetMediaRepairControllerTest extends TestCase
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
        Permission::findOrCreate('upload pet media');
        $role = Role::findOrCreate('admin');
        $role->givePermissionTo('upload pet media');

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

    public function test_admin_can_repair_pet_media(): void
    {
        ['pet' => $pet, 'dirPath' => $dirPath] = $this->createPetWithLegacyPhoto();
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin)->post(route('pets.repair-media', $pet));

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertCount(1, $pet->refresh()->getMedia('photos'));

        $pet->refresh()->clearMediaCollection('photos');
        Storage::deleteDirectory($dirPath);
    }

    public function test_activity_is_logged(): void
    {
        ['pet' => $pet, 'dirPath' => $dirPath] = $this->createPetWithLegacyPhoto();
        $admin = $this->createAdmin();

        $this->actingAs($admin)->post(route('pets.repair-media', $pet));

        $activity = Activity::query()
            ->where('subject_type', Pet::class)
            ->where('subject_id', $pet->id)
            ->where('description', 'reparó las imágenes')
            ->first();

        $this->assertNotNull($activity);
        $this->assertEquals($admin->id, $activity->causer_id);

        $pet->refresh()->clearMediaCollection('photos');
        Storage::deleteDirectory($dirPath);
    }

    public function test_returns_error_when_nothing_to_repair(): void
    {
        ['pet' => $pet, 'dirPath' => $dirPath] = $this->createPetWithLegacyPhoto();
        $admin = $this->createAdmin();

        Storage::delete($dirPath.'/original_photo.jpg');

        $response = $this->actingAs($admin)->post(route('pets.repair-media', $pet));

        $response->assertRedirect();
        $response->assertSessionHasErrors('error');

        Storage::deleteDirectory($dirPath);
    }

    public function test_user_without_permission_is_forbidden(): void
    {
        ['pet' => $pet, 'dirPath' => $dirPath] = $this->createPetWithLegacyPhoto();
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('pets.repair-media', $pet));

        $response->assertForbidden();

        Storage::deleteDirectory($dirPath);
    }

    public function test_guest_is_redirected(): void
    {
        ['pet' => $pet, 'dirPath' => $dirPath] = $this->createPetWithLegacyPhoto();

        $response = $this->post(route('pets.repair-media', $pet));

        $response->assertRedirect(route('login'));

        Storage::deleteDirectory($dirPath);
    }
}
