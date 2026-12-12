<?php

namespace Tests\Unit\Actions;

use App\Actions\GeneratePoster;
use App\Enums\PosterTemplate;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Laravel\Facades\Image;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(GeneratePoster::class)]
class GeneratePosterTest extends TestCase
{
    use DatabaseTransactions;

    private string $sourcePhoto;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');

        $this->sourcePhoto = sys_get_temp_dir().'/poster-test-'.uniqid().'.jpg';
        Image::createImage(600, 600)->fill('#3498db')->save($this->sourcePhoto, quality: 80);
    }

    protected function tearDown(): void
    {
        if (file_exists($this->sourcePhoto)) {
            unlink($this->sourcePhoto);
        }
        parent::tearDown();
    }

    public function test_generates_square_and_vertical_with_correct_dimensions(): void
    {
        $action = new GeneratePoster;

        $poster = $action->execute(
            PosterTemplate::Lost,
            [$this->sourcePhoto],
            ['name' => 'Toby', 'zone' => 'Palermo', 'phone' => '11-1234-5678'],
        );

        Storage::disk('public')->assertExists($poster->square_path);
        Storage::disk('public')->assertExists($poster->vertical_path);

        $square = Image::decode(Storage::disk('public')->path($poster->square_path));
        $vertical = Image::decode(Storage::disk('public')->path($poster->vertical_path));

        $this->assertSame(1080, $square->width());
        $this->assertSame(1080, $square->height());
        $this->assertSame(1080, $vertical->width());
        $this->assertSame(1920, $vertical->height());
    }

    public function test_handles_multiple_photos_in_collage(): void
    {
        $second = sys_get_temp_dir().'/poster-test-b-'.uniqid().'.jpg';
        $third = sys_get_temp_dir().'/poster-test-c-'.uniqid().'.jpg';
        Image::createImage(400, 400)->fill('#e74c3c')->save($second, quality: 80);
        Image::createImage(400, 400)->fill('#2ecc71')->save($third, quality: 80);

        $action = new GeneratePoster;
        $poster = $action->execute(
            PosterTemplate::Found,
            [$this->sourcePhoto, $second, $third],
            ['zone' => 'Belgrano'],
        );

        Storage::disk('public')->assertExists($poster->square_path);
        Storage::disk('public')->assertExists($poster->vertical_path);

        unlink($second);
        unlink($third);
    }

    public function test_persists_sanitized_payload(): void
    {
        $action = new GeneratePoster;

        $poster = $action->execute(
            PosterTemplate::Seen,
            [$this->sourcePhoto],
            [
                'name' => str_repeat('a', 500),
                'zone' => 'Núñez',
                'description' => 'Vi un perro chico',
                'extra' => 'ignored',
            ],
        );

        $this->assertSame(255, mb_strlen($poster->payload['name']));
        $this->assertSame('Núñez', $poster->payload['zone']);
        $this->assertArrayNotHasKey('extra', $poster->payload);
        $this->assertNull($poster->payload['phone']);
    }
}
