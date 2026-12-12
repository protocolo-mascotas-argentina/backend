<?php

namespace Tests\Feature;

use App\Http\Controllers\PetController;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(PetController::class)]
class PetProfilePostersGalleryTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Permission::firstOrCreate(['name' => 'system']);
        Storage::fake('public');
        Storage::fake(config('media-library.disk_name'));
    }

    private function lostPet(?User $owner = null): Pet
    {
        $pet = Pet::factory()->create();
        LostPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'user_id' => $owner?->id ?? User::factory(),
            'expires_at' => now()->addDays(10),
        ]);

        return $pet;
    }

    private function addPoster(Pet $pet, bool $withStory = false): void
    {
        $media = $pet->addMedia(UploadedFile::fake()->image('cartel.jpg', 1080, 1080));

        if ($withStory) {
            $media->withCustomProperties(['vertical_path' => 'posters/test/vertical.jpg', 'disk' => 'public']);
        }

        $media->toMediaCollection('posters');
    }

    public function test_owner_sees_carteles_with_story_download(): void
    {
        $owner = User::factory()->create();
        $pet = $this->lostPet($owner);
        $this->addPoster($pet, withStory: true);

        $this->actingAs($owner)
            ->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertSee('id="carteles"', false)
            ->assertSee('vertical.jpg');
    }

    public function test_admin_sees_carteles(): void
    {
        $admin = User::factory()->create();
        $admin->givePermissionTo('system');
        $pet = $this->lostPet();
        $this->addPoster($pet, withStory: true);

        $this->actingAs($admin)
            ->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertSee('id="carteles"', false)
            ->assertSee('vertical.jpg');
    }

    public function test_story_link_absent_when_no_vertical_stored(): void
    {
        $owner = User::factory()->create();
        $pet = $this->lostPet($owner);
        $this->addPoster($pet, withStory: false);

        $this->actingAs($owner)
            ->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertSee('id="carteles"', false)
            ->assertDontSee('vertical.jpg');
    }

    public function test_guest_cannot_see_carteles(): void
    {
        $pet = $this->lostPet();
        $this->addPoster($pet, withStory: true);

        $this->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertDontSee('id="carteles"', false)
            ->assertDontSee('vertical.jpg');
    }

    public function test_non_owner_cannot_see_carteles(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $pet = $this->lostPet($owner);
        $this->addPoster($pet, withStory: true);

        $this->actingAs($stranger)
            ->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertDontSee('id="carteles"', false);
    }
}
