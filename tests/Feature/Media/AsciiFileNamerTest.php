<?php

namespace Tests\Feature\Media;

use App\Models\Pet;
use App\Services\Media\AsciiFileNamer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Encoders\JpegEncoder;
use Intervention\Image\Laravel\Facades\Image;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(AsciiFileNamer::class)]
class AsciiFileNamerTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_configured_namer_is_the_ascii_one(): void
    {
        $this->assertSame(AsciiFileNamer::class, config('media-library.file_namer'));
    }

    public function test_an_accent_is_folded_rather_than_carried_into_the_path(): void
    {
        $namer = new AsciiFileNamer;

        $this->assertSame('Nono-en-la-plaza', $namer->originalFileName('Ñoño-en-la-plaza.jpg'));
        $this->assertSame('mi-perrito-querido', $namer->originalFileName('mi-perrito-querido.jpeg'));
    }

    public function test_a_name_that_folds_away_to_nothing_falls_back_to_a_digest(): void
    {
        $namer = new AsciiFileNamer;

        $this->assertSame('foto-'.substr(md5('日本語'), 0, 12), $namer->originalFileName('日本語.jpg'));
    }

    public function test_a_photo_uploaded_with_an_accented_name_lands_on_an_ascii_path(): void
    {
        Storage::fake('public');

        $source = storage_path('framework/testing/Ñoño en la plaza.jpg');
        @mkdir(dirname($source), 0777, true);
        file_put_contents(
            $source,
            (string) Image::createImage(60, 60)->fill('#336699')->encode(new JpegEncoder(quality: 90))
        );

        $pet = Pet::factory()->create();
        $media = $pet->addMedia($source)->toMediaCollection('photos');

        $this->assertSame('Nono-en-la-plaza.jpg', $media->file_name);
        $this->assertSame(0, preg_match('/[^ -~]/', $media->getPath()));
    }
}
