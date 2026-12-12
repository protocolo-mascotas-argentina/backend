<?php

namespace Tests\Feature;

use App\Enums\MediaCategory;
use App\Enums\MediaVisibility;
use App\Models\FormSubmission;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\User;
use App\Services\Media\MediaClassification;
use App\Services\Media\MediaGate;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

#[CoversClass(MediaGate::class)]
#[CoversClass(MediaClassification::class)]
class PetMediaVisibilityTest extends TestCase
{
    use DatabaseTransactions;

    private MediaGate $gate;

    protected function setUp(): void
    {
        parent::setUp();

        config(['media-library.disk_name' => 'public']);

        $this->gate = app(MediaGate::class);
    }

    public function test_uploaded_photos_are_public_pet_photos_by_default(): void
    {
        $pet = $this->makeLostPet();
        $media = $this->attachPhoto($pet);

        $classification = MediaClassification::for($media);

        $this->assertSame(MediaCategory::PetPhoto, $classification->category);
        $this->assertSame(MediaVisibility::Everyone, $classification->visibility);
        $this->assertFalse($classification->isReviewed());
        $this->assertTrue($this->gate->allows($media, null));
    }

    public function test_generated_posters_default_to_staff_only(): void
    {
        $pet = $this->makeLostPet();
        $media = $this->attachPhoto($pet, 'posters');

        $classification = MediaClassification::for($media);

        $this->assertSame(MediaCategory::Poster, $classification->category);
        $this->assertSame(MediaVisibility::Staff, $classification->visibility);
        $this->assertFalse($this->gate->allows($media, null));
    }

    public function test_reserved_photo_is_hidden_from_strangers_and_shown_to_the_community(): void
    {
        $pet = $this->makeLostPet();
        $media = $this->restrict($this->attachPhoto($pet), MediaVisibility::Community);

        $stranger = User::factory()->create();
        $poster = User::factory()->create();
        FormSubmission::factory()->create(['user_id' => $poster->id]);

        $this->assertFalse($this->gate->allows($media, null));
        $this->assertFalse($this->gate->allows($media, $stranger));
        $this->assertTrue($this->gate->allows($media, $poster));
    }

    public function test_internal_photo_is_hidden_even_from_the_community(): void
    {
        $pet = $this->makeLostPet();
        $media = $this->restrict($this->attachPhoto($pet), MediaVisibility::Staff);

        $poster = User::factory()->create();
        FormSubmission::factory()->create(['user_id' => $poster->id]);

        $this->assertFalse($this->gate->allows($media, $poster));
        $this->assertTrue($this->gate->allows($media, $this->staffUser()));
    }

    public function test_the_family_always_sees_its_own_restricted_photos(): void
    {
        $pet = $this->makeLostPet();
        $owner = $pet->lostPet->user;
        $media = $this->restrict($this->attachPhoto($pet), MediaVisibility::Staff);

        $this->assertTrue($this->gate->allows($media, $owner));
    }

    public function test_restricting_the_first_photo_promotes_the_next_public_one(): void
    {
        $pet = $this->makeLostPet();
        $first = $this->attachPhoto($pet);
        $second = $this->attachPhoto($pet);

        $this->assertSame($first->id, $pet->fresh()->primaryPublicPhoto()?->id);

        $this->restrict($first, MediaVisibility::Community);

        $this->assertSame($second->id, $pet->fresh()->primaryPublicPhoto()?->id);
    }

    public function test_public_gallery_urls_drop_restricted_photos(): void
    {
        $pet = $this->makeLostPet();
        $this->restrict($this->attachPhoto($pet), MediaVisibility::Community);
        $this->attachPhoto($pet);

        $this->assertCount(1, $pet->fresh()->publicPhotos());
        $this->assertCount(1, $pet->fresh()->lostPet->getGalleryURLs());
    }

    public function test_a_pet_with_only_restricted_photos_has_no_public_cover(): void
    {
        $pet = $this->makeLostPet();
        $this->restrict($this->attachPhoto($pet), MediaVisibility::Community);

        $this->assertNull($pet->fresh()->primaryPublicPhoto());
        $this->assertTrue($pet->fresh()->hasRestrictedPhotos());
    }

    public function test_the_owner_gallery_shows_restricted_photos_the_public_one_does_not(): void
    {
        $pet = $this->makeLostPet();
        $this->restrict($this->attachPhoto($pet), MediaVisibility::Community);
        $this->attachPhoto($pet);

        $pet = $pet->fresh();

        $this->assertCount(2, $pet->visiblePhotos($pet->lostPet->user));
        $this->assertCount(1, $pet->visiblePhotos(null));
        $this->assertCount(2, $pet->allPhotos());
    }

    private function restrict(Media $media, MediaVisibility $visibility): Media
    {
        $media->setCustomProperty(MediaClassification::KEY_VISIBILITY, $visibility->value);
        $media->setCustomProperty(MediaClassification::KEY_CATEGORY, MediaCategory::Family->value);
        $media->setCustomProperty(MediaClassification::KEY_CLASSIFIED_AT, now()->toIso8601String());
        $media->save();

        return $media;
    }

    private function staffUser(): User
    {
        Permission::findOrCreate(MediaGate::PERMISSION, 'web');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $user = User::factory()->create();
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
            'user_id' => User::factory()->create()->id,
        ]);

        return $pet->refresh();
    }

    private function attachPhoto(Pet $pet, string $collection = 'photos'): Media
    {
        return $pet->addMediaFromString($this->createMinimalJpeg())
            ->usingFileName('photo-'.uniqid().'.jpg')
            ->toMediaCollection($collection);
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
