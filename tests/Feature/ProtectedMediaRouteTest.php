<?php

namespace Tests\Feature;

use App\Actions\ClassifyPetMedia;
use App\Enums\MediaCategory;
use App\Enums\MediaVisibility;
use App\Http\Controllers\ProtectedMediaController;
use App\Models\FormSubmission;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\User;
use App\Services\Media\MediaGate;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

#[CoversClass(ProtectedMediaController::class)]
class ProtectedMediaRouteTest extends TestCase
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

    public function test_a_stranger_gets_a_not_found_for_a_reserved_photo(): void
    {
        [$pet, $media] = $this->restrictedPhoto(MediaVisibility::Community);

        $this->get(route('media.protected', ['media' => $media->id]))->assertNotFound();
        $this->actingAs(User::factory()->create())
            ->get(route('media.protected', ['media' => $media->id]))
            ->assertNotFound();
    }

    public function test_the_community_reaches_a_reserved_photo_but_not_an_internal_one(): void
    {
        [$pet, $reserved] = $this->restrictedPhoto(MediaVisibility::Community);
        $internal = $this->attachPhoto($pet);
        app(ClassifyPetMedia::class)->execute($internal, MediaCategory::Family, MediaVisibility::Staff, $this->staffUser());

        $poster = User::factory()->create();
        FormSubmission::factory()->create(['user_id' => $poster->id]);

        $this->actingAs($poster)->get(route('media.protected', ['media' => $reserved->id]))->assertOk();
        $this->actingAs($poster)->get(route('media.protected', ['media' => $internal->id]))->assertNotFound();
    }

    public function test_the_family_and_staff_reach_an_internal_photo(): void
    {
        [$pet, $media] = $this->restrictedPhoto(MediaVisibility::Staff);

        $this->actingAs($pet->lostPet->user)
            ->get(route('media.protected', ['media' => $media->id]))
            ->assertOk();

        $this->actingAs($this->staffUser())
            ->get(route('media.protected', ['media' => $media->id]))
            ->assertOk();
    }

    public function test_the_response_is_marked_private_and_unindexable(): void
    {
        [$pet, $media] = $this->restrictedPhoto(MediaVisibility::Community);

        $this->actingAs($this->staffUser())
            ->get(route('media.protected', ['media' => $media->id]))
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, noimageindex')
            ->assertHeader('Cache-Control', 'max-age=3600, no-transform, private');
    }

    public function test_an_unknown_conversion_falls_back_to_the_original(): void
    {
        [$pet, $media] = $this->restrictedPhoto(MediaVisibility::Community);

        $this->actingAs($this->staffUser())
            ->get(route('media.protected', ['media' => $media->id, 'conversion' => 'inexistente']))
            ->assertOk();
    }

    /**
     * @return array{0: Pet, 1: Media}
     */
    private function restrictedPhoto(MediaVisibility $visibility): array
    {
        $pet = $this->makeLostPet();
        $media = $this->attachPhoto($pet);

        app(ClassifyPetMedia::class)->execute($media, MediaCategory::Family, $visibility, $this->staffUser());

        return [$pet->fresh(), $media->refresh()];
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
