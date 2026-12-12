<?php

namespace Tests\Feature;

use App\Actions\ClassifyPetMedia;
use App\Enums\MediaCategory;
use App\Enums\MediaVisibility;
use App\Http\Controllers\Admin\MediaReviewQueueController;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\User;
use App\Services\Media\MediaClassification;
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

#[CoversClass(MediaReviewQueueController::class)]
class MediaReviewQueueTest extends TestCase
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

    public function test_a_user_without_the_permission_cannot_open_the_queue(): void
    {
        $this->actingAs(User::factory()->create(['email_verified_at' => now()]))
            ->get(route('admin.media-review.index'))
            ->assertForbidden();
    }

    public function test_the_queue_lists_photos_nobody_reviewed_yet(): void
    {
        $pet = $this->makeLostPet();
        $this->attachPhoto($pet);

        $this->actingAs($this->staffUser())
            ->get(route('admin.media-review.index'))
            ->assertOk()
            ->assertSee('Revisión de fotos')
            ->assertSee($pet->reference());
    }

    public function test_a_reviewed_photo_leaves_the_unreviewed_tab_and_shows_up_under_family(): void
    {
        $pet = $this->makeLostPet();
        $media = $this->attachPhoto($pet);
        $staff = $this->staffUser();

        app(ClassifyPetMedia::class)->execute($media, MediaCategory::Family, MediaVisibility::Community, $staff);

        $this->actingAs($staff)
            ->get(route('admin.media-review.index', ['estado' => 'sin-clasificar']))
            ->assertOk()
            ->assertDontSee($pet->reference());

        $this->actingAs($staff)
            ->get(route('admin.media-review.index', ['estado' => 'familia']))
            ->assertOk()
            ->assertSee($pet->reference());

        $this->actingAs($staff)
            ->get(route('admin.media-review.index', ['estado' => 'restringidas']))
            ->assertOk()
            ->assertSee($pet->reference());
    }

    public function test_a_batch_can_be_reclassified_in_one_pass(): void
    {
        $pet = $this->makeLostPet();
        $first = $this->attachPhoto($pet);
        $second = $this->attachPhoto($pet);

        $this->actingAs($this->staffUser())
            ->from(route('admin.media-review.index'))
            ->post(route('admin.media-review.update'), [
                'media_ids' => [$first->id, $second->id],
                'category' => MediaCategory::Family->value,
                'visibility' => MediaVisibility::Staff->value,
            ])
            ->assertRedirect(route('admin.media-review.index'));

        foreach ([$first, $second] as $media) {
            $classification = MediaClassification::for($media->refresh());

            $this->assertSame(MediaCategory::Family, $classification->category);
            $this->assertSame(MediaVisibility::Staff, $classification->visibility);
            $this->assertSame('media-private', $media->disk);
        }

        $this->assertNull($pet->fresh()->primaryPublicPhoto());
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
