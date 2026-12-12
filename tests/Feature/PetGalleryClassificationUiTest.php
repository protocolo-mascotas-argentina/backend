<?php

namespace Tests\Feature;

use App\Actions\ClassifyPetMedia;
use App\Enums\MediaCategory;
use App\Enums\MediaVisibility;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\User;
use App\Services\Media\MediaGate;
use App\Utils\Enums\PostStatus;
use App\View\Components\PetImageGallery;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

#[CoversClass(PetImageGallery::class)]
class PetGalleryClassificationUiTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'media-library.disk_name' => 'public',
            'biz.media.private_disk' => 'media-private',
            'services.telegram-bot-api.chat_id' => null,
        ]);

        Storage::fake('public');
        Storage::fake('media-private');
        Notification::fake();
    }

    public function test_the_classification_control_is_offered_to_staff_only(): void
    {
        $pet = $this->makeLostPet();
        $this->attachPhoto($pet);

        $this->actingAs($this->staffUser())
            ->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertSee('Clasificación')
            ->assertSee('Familia (aparecen personas)');

        $this->actingAs($pet->lostPet->user)
            ->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertDontSee('Familia (aparecen personas)');
    }

    public function test_a_restricted_photo_is_never_rendered_with_a_public_disk_url(): void
    {
        $pet = $this->makeLostPet();
        $media = $this->attachPhoto($pet);
        $staff = $this->staffUser();

        app(ClassifyPetMedia::class)->execute($media, MediaCategory::Family, MediaVisibility::Community, $staff);

        $response = $this->actingAs($staff)->get(route('pet.profile', $pet->fresh()));

        $response->assertOk();

        $content = $this->unescaped($response->getContent());

        $this->assertStringContainsString('/media/'.$media->id, $content);
        $this->assertStringNotContainsString('uploaded-media', $content);
    }

    public function test_the_public_page_does_not_expose_a_restricted_photo_at_all(): void
    {
        $pet = $this->makeLostPet();
        $media = $this->attachPhoto($pet);

        app(ClassifyPetMedia::class)->execute($media, MediaCategory::Family, MediaVisibility::Community, $this->staffUser());

        $response = $this->get(route('pet.profile', $pet->fresh()));

        $response->assertOk();

        $content = $this->unescaped($response->getContent());

        $this->assertStringNotContainsString('/media/'.$media->id, $content);
        $this->assertStringNotContainsString('uploaded-media', $content);
    }

    /**
     * Image URLs reach the page inside a JSON payload, so slashes arrive escaped.
     */
    private function unescaped(string $content): string
    {
        return str_replace('\\', '', $content);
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
