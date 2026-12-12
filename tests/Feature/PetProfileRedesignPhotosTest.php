<?php

namespace Tests\Feature;

use App\Http\Controllers\PetController;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\User;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(PetController::class)]
class PetProfileRedesignPhotosTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        config(['media-library.disk_name' => 'public']);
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

    private function attachPhotos(Pet $pet, int $count): void
    {
        for ($i = 0; $i < $count; $i++) {
            $pet->addMediaFromString($this->createMinimalJpeg())
                ->usingFileName("photo-{$i}.jpg")
                ->toMediaCollection('photos');
        }
    }

    public function test_photos_section_and_nav_pill_render(): void
    {
        $pet = $this->makeLostPet();

        $this->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertViewIs('pets.v2.show')
            ->assertSee('Fotos adicionales')
            ->assertSee('data-nav="Fotos"', false);
    }

    public function test_uploader_is_offered_when_below_the_photo_limit(): void
    {
        $pet = $this->makeLostPet();

        $this->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertSee('Agregar fotos')
            ->assertSee('Cuantas más fotos tengamos, mejor.');
    }

    public function test_uploader_is_hidden_once_the_photo_limit_is_reached(): void
    {
        $pet = $this->makeLostPet();
        $this->attachPhotos($pet, 8);

        $this->get(route('pet.profile', $pet->refresh()))
            ->assertOk()
            ->assertSee('Fotos adicionales')
            ->assertDontSee('Agregar fotos');
    }

    public function test_gallery_renders_when_the_pet_has_photos(): void
    {
        $pet = $this->makeLostPet();
        $this->attachPhotos($pet, 2);

        $this->get(route('pet.profile', $pet->refresh()))
            ->assertOk()
            ->assertSee('slideshow(', false);
    }
}
