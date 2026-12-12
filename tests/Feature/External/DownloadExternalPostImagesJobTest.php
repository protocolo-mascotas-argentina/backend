<?php

namespace Tests\Feature\External;

use App\Jobs\External\DownloadExternalPostImagesJob;
use App\Models\ExternalPost;
use App\Utils\Enums\ExternalPostStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Encoders\JpegEncoder;
use Intervention\Image\Encoders\PngEncoder;
use Intervention\Image\Laravel\Facades\Image;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(DownloadExternalPostImagesJob::class)]
class DownloadExternalPostImagesJobTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_stages_a_downloaded_photo(): void
    {
        Bus::fake();
        Storage::fake('public');

        Http::fake(['*' => Http::response($this->jpegBytes(), 200)]);

        $post = $this->importedPost();

        (new DownloadExternalPostImagesJob($post->id))->handle();

        $staged = Storage::disk('public')->files('uploads/'.$post->event_id);

        $this->assertCount(1, $staged);
        $this->assertMatchesRegularExpression('#/photo_[a-f0-9]{32}\.jpg$#', '/'.$staged[0]);
        $this->assertSame(ExternalPostStatus::Downloaded, $post->fresh()->status);
    }

    public function test_an_error_page_answered_with_a_200_is_not_staged_as_a_photo(): void
    {
        Bus::fake();
        Storage::fake('public');

        Http::fake(['*' => Http::response('<html><body>Not found</body></html>', 200)]);

        $post = $this->importedPost();

        (new DownloadExternalPostImagesJob($post->id))->handle();

        $this->assertSame([], Storage::disk('public')->files('uploads/'.$post->event_id));
    }

    public function test_the_staged_file_is_a_jpeg_whatever_the_cdn_served(): void
    {
        Bus::fake();
        Storage::fake('public');

        Http::fake(['*' => Http::response($this->pngBytes(), 200)]);

        $post = $this->importedPost();

        (new DownloadExternalPostImagesJob($post->id))->handle();

        $staged = Storage::disk('public')->files('uploads/'.$post->event_id);

        $this->assertCount(1, $staged);
        $this->assertSame(
            'image/jpeg',
            Image::decodeBinary(Storage::disk('public')->get($staged[0]))->origin()->mediaType()
        );
    }

    private function importedPost(): ExternalPost
    {
        return ExternalPost::factory()->create([
            'status' => ExternalPostStatus::Pending->value,
            'raw' => ['images' => ['https://scontent.cdninstagram.com/foto.jpg']],
        ]);
    }

    private function jpegBytes(): string
    {
        return (string) Image::createImage(40, 40)->fill('#336699')->encode(new JpegEncoder(quality: 90));
    }

    private function pngBytes(): string
    {
        return (string) Image::createImage(40, 40)->fill('#336699')->encode(new PngEncoder);
    }
}
