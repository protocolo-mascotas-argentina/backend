<?php

namespace Tests\Feature\Actions;

use App\Actions\GenerateXSmallThumbnail;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(GenerateXSmallThumbnail::class)]
class GenerateXSmallThumbnailTest extends TestCase
{
    public function test_it_generates_xsmall_thumbnail_from_thumb(): void
    {
        Storage::fake('local');

        $directory = 'public/uploads/test-event';
        $thumbContent = $this->createTestJpeg();
        Storage::put($directory.'/thumb.jpg', $thumbContent);

        $generator = new GenerateXSmallThumbnail;
        $result = $generator->execute($directory);

        $this->assertTrue($result);
        Storage::assertExists($directory.'/xsmall_thumb.jpg');
    }

    public function test_it_returns_false_when_no_source_file_exists(): void
    {
        Storage::fake('local');

        $directory = 'public/uploads/empty-event';
        Storage::makeDirectory($directory);

        $generator = new GenerateXSmallThumbnail;
        $result = $generator->execute($directory);

        $this->assertFalse($result);
        Storage::assertMissing($directory.'/xsmall_thumb.jpg');
    }

    public function test_it_falls_back_to_optimized_when_no_thumb(): void
    {
        Storage::fake('local');

        $directory = 'public/uploads/test-event-2';
        $content = $this->createTestJpeg();
        Storage::put($directory.'/optimized.jpg', $content);

        $generator = new GenerateXSmallThumbnail;
        $result = $generator->execute($directory);

        $this->assertTrue($result);
        Storage::assertExists($directory.'/xsmall_thumb.jpg');
    }

    protected function createTestJpeg(): string
    {
        $image = imagecreatetruecolor(200, 200);
        $color = imagecolorallocate($image, 255, 100, 50);
        imagefill($image, 0, 0, $color);

        ob_start();
        imagejpeg($image, null, 80);
        $content = ob_get_clean();
        imagedestroy($image);

        return $content;
    }
}
