<?php

namespace Tests\Feature;

use App\Actions\RepairPetMedia;
use App\Models\Contact;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\User;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(RepairPetMedia::class)]
class RepairPetMediaTest extends TestCase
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
        Storage::put($dirPath.'/photo_1_1764894563.jpg', $this->createMinimalJpeg());

        return compact('pet', 'dirPath');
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

    public function test_legacy_photo_is_imported_into_media_collection_with_conversions(): void
    {
        ['pet' => $pet, 'dirPath' => $dirPath] = $this->createPetWithLegacyPhoto();

        $this->assertTrue(app(RepairPetMedia::class)->execute($pet));

        $media = $pet->refresh()->getMedia('photos');
        $this->assertCount(1, $media);
        $this->assertTrue($media->first()->hasGeneratedConversion('thumb'));
        $this->assertTrue($media->first()->hasGeneratedConversion('optimized'));

        $pet->clearMediaCollection('photos');
        Storage::deleteDirectory($dirPath);
    }

    public function test_missing_conversion_file_is_regenerated(): void
    {
        ['pet' => $pet, 'dirPath' => $dirPath] = $this->createPetWithLegacyPhoto();
        $pet->addMedia(Storage::path($dirPath.'/photo_1_1764894563.jpg'))
            ->preservingOriginal()
            ->toMediaCollection('photos');

        $media = $pet->refresh()->getMedia('photos')->first();
        $thumbPath = $media->getPath('thumb');
        unlink($thumbPath);
        $this->assertFileDoesNotExist($thumbPath);

        $this->assertTrue(app(RepairPetMedia::class)->execute($pet));
        $this->assertFileExists($thumbPath);

        $pet->clearMediaCollection('photos');
        Storage::deleteDirectory($dirPath);
    }

    public function test_returns_false_when_nothing_is_dangling(): void
    {
        ['pet' => $pet, 'dirPath' => $dirPath] = $this->createPetWithLegacyPhoto();
        $pet->addMedia(Storage::path($dirPath.'/photo_1_1764894563.jpg'))
            ->preservingOriginal()
            ->toMediaCollection('photos');

        $this->assertFalse(app(RepairPetMedia::class)->execute($pet->refresh()));

        $pet->clearMediaCollection('photos');
        Storage::deleteDirectory($dirPath);
    }

    public function test_returns_false_when_no_source_and_no_media(): void
    {
        ['pet' => $pet, 'dirPath' => $dirPath] = $this->createPetWithLegacyPhoto();
        Storage::delete($dirPath.'/photo_1_1764894563.jpg');

        $this->assertFalse(app(RepairPetMedia::class)->execute($pet));

        Storage::deleteDirectory($dirPath);
    }

    public function test_command_repairs_a_single_pet(): void
    {
        ['pet' => $pet, 'dirPath' => $dirPath] = $this->createPetWithLegacyPhoto();

        $this->artisan('app:repair-pet-media', ['pet' => $pet->id])
            ->assertSuccessful();

        $this->assertCount(1, $pet->refresh()->getMedia('photos'));

        $pet->clearMediaCollection('photos');
        Storage::deleteDirectory($dirPath);
    }
}
