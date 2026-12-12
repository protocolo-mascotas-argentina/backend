<?php

namespace Tests\Feature;

use App\Actions\ClassifyPetMedia;
use App\Enums\MediaCategory;
use App\Enums\MediaVisibility;
use App\Http\Controllers\Admin\PetMediaClassificationController;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\User;
use App\Notifications\PetMediaReclassified;
use App\Services\Media\MediaClassification;
use App\Services\Media\MediaGate;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\MediaLibrary\Support\PathGenerator\PathGeneratorFactory;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

#[CoversClass(PetMediaClassificationController::class)]
#[CoversClass(ClassifyPetMedia::class)]
class PetMediaClassificationTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'media-library.disk_name' => 'public',
            'biz.media.private_disk' => 'media-private',
            'services.telegram-bot-api.chat_id' => '-100999',
        ]);

        Storage::fake('public');
        Storage::fake('media-private');
    }

    public function test_staff_can_hide_a_family_photo_and_the_file_leaves_the_public_disk(): void
    {
        Notification::fake();

        $pet = $this->makeLostPet();
        $media = $this->attachPhoto($pet);
        $directory = rtrim(PathGeneratorFactory::create($media)->getPath($media), '/');

        $this->assertTrue(Storage::disk('public')->exists($directory));

        $this->actingAs($this->staffUser())
            ->putJson(route('admin.pets.media.classify', ['pet' => $pet, 'media' => $media]), [
                'category' => MediaCategory::Family->value,
                'visibility' => MediaVisibility::Community->value,
            ])
            ->assertOk()
            ->assertJsonPath('category', MediaCategory::Family->value)
            ->assertJsonPath('visibility', MediaVisibility::Community->value);

        $media->refresh();
        $classification = MediaClassification::for($media);

        $this->assertSame(MediaCategory::Family, $classification->category);
        $this->assertSame(MediaVisibility::Community, $classification->visibility);
        $this->assertTrue($classification->isReviewed());

        $this->assertSame('media-private', $media->disk);
        $this->assertSame('media-private', $media->conversions_disk);
        $this->assertTrue(Storage::disk('media-private')->exists($directory));
        $this->assertFalse(Storage::disk('public')->exists($directory));

        $this->assertDatabaseHas('activity_log', ['description' => 'reclasificó una foto de la mascota']);
        Notification::assertSentOnDemand(PetMediaReclassified::class);
    }

    public function test_publishing_a_photo_again_brings_the_file_back_to_the_public_disk(): void
    {
        Notification::fake();

        $pet = $this->makeLostPet();
        $media = $this->attachPhoto($pet);
        $directory = rtrim(PathGeneratorFactory::create($media)->getPath($media), '/');
        $staff = $this->staffUser();

        app(ClassifyPetMedia::class)->execute($media, MediaCategory::Family, MediaVisibility::Staff, $staff);

        $this->actingAs($staff)
            ->putJson(route('admin.pets.media.classify', ['pet' => $pet, 'media' => $media]), [
                'category' => MediaCategory::PetPhoto->value,
                'visibility' => MediaVisibility::Everyone->value,
            ])
            ->assertOk();

        $media->refresh();

        $this->assertSame('public', $media->disk);
        $this->assertTrue(Storage::disk('public')->exists($directory));
        $this->assertFalse(Storage::disk('media-private')->exists($directory));
    }

    public function test_a_user_without_the_permission_cannot_classify(): void
    {
        $pet = $this->makeLostPet();
        $media = $this->attachPhoto($pet);

        $this->actingAs($pet->lostPet->user)
            ->putJson(route('admin.pets.media.classify', ['pet' => $pet, 'media' => $media]), [
                'category' => MediaCategory::Family->value,
                'visibility' => MediaVisibility::Community->value,
            ])
            ->assertForbidden();

        $this->assertSame(MediaVisibility::Everyone, MediaClassification::for($media->refresh())->visibility);
    }

    public function test_a_photo_belonging_to_another_pet_is_rejected(): void
    {
        $pet = $this->makeLostPet();
        $other = $this->makeLostPet();
        $media = $this->attachPhoto($other);

        $this->actingAs($this->staffUser())
            ->putJson(route('admin.pets.media.classify', ['pet' => $pet, 'media' => $media]), [
                'category' => MediaCategory::Family->value,
                'visibility' => MediaVisibility::Community->value,
            ])
            ->assertStatus(422);
    }

    public function test_an_unknown_visibility_is_rejected(): void
    {
        $pet = $this->makeLostPet();
        $media = $this->attachPhoto($pet);

        $this->actingAs($this->staffUser())
            ->putJson(route('admin.pets.media.classify', ['pet' => $pet, 'media' => $media]), [
                'category' => MediaCategory::Family->value,
                'visibility' => 9,
            ])
            ->assertStatus(422);
    }

    private function staffUser(): User
    {
        Permission::findOrCreate(MediaGate::PERMISSION, 'web');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->givePermissionTo(MediaGate::PERMISSION);

        return $user;
    }

    private function makeLostPet(): Pet
    {
        $pet = Pet::factory()->create(['name' => 'Toby']);
        LostPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'status' => PostStatus::ACTIVE->value,
            'expires_at' => now()->addDays(30),
            'user_id' => User::factory()->create(['email_verified_at' => now()])->id,
        ]);

        return $pet->refresh();
    }

    private function attachPhoto(Pet $pet): Media
    {
        return $pet->addMediaFromString($this->createMinimalJpeg())
            ->usingFileName('photo-'.uniqid().'.jpg')
            ->toMediaCollection('photos');
    }

    private function createMinimalJpeg(): string
    {
        $image = imagecreatetruecolor(100, 100);
        imagefill($image, 0, 0, imagecolorallocate($image, 255, 0, 0));

        ob_start();
        imagejpeg($image, null, 85);
        $content = ob_get_clean();

        imagedestroy($image);

        return $content;
    }
}
