<?php

namespace App\Jobs\External;

use App\Models\ExternalPost;
use App\Services\Process\ProcessFormSubmission;
use App\Utils\Enums\ExternalPostStatus;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Encoders\JpegEncoder;
use Intervention\Image\Laravel\Facades\Image;
use Throwable;

/**
 * Downloads an imported post's Instagram images into the event's staging
 * directory ({@see ProcessFormSubmission::attachStagedPhotosToPet}
 * later moves them into the Pet's media library), naming them with the same
 * `photo_<md5>.jpg` convention as user uploads.
 */
class DownloadExternalPostImagesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $externalPostId) {}

    public function handle(): void
    {
        $post = ExternalPost::find($this->externalPostId);

        if ($post === null) {
            return;
        }

        try {
            $urls = $this->imageUrls($post);
            $dir = 'uploads/'.$post->event_id;
            $disk = Storage::disk('public');

            foreach ($urls as $url) {
                $this->download($disk, $dir, $url);
            }

            $post->markStatus(ExternalPostStatus::Downloaded);

            ClassifyExternalPostJob::dispatch($post->id);
        } catch (Throwable $e) {
            Log::error("Failed downloading images for ExternalPost #{$post->id}: {$e->getMessage()}");
            $post->markStatus(ExternalPostStatus::Failed, $e->getMessage());
        }
    }

    /**
     * @return array<int, string>
     */
    private function imageUrls(ExternalPost $post): array
    {
        $raw = $post->raw ?? [];

        $urls = Arr::get($raw, 'images', []);

        if (empty($urls)) {
            $urls = array_filter([Arr::get($raw, 'displayUrl')]);
        }

        return collect($urls)
            ->filter(fn ($u) => is_string($u) && $u !== '')
            ->values()
            ->all();
    }

    /**
     * A 200 from a photo CDN is not a promise of a photo: an expired Instagram
     * url answers with an error page, and a `.jpg` holding html reaches the pet
     * as a photo nothing downstream can open. The bytes are decoded here, where
     * the url is still at hand to say what went wrong, and written back as the
     * jpeg the filename claims.
     */
    private function download(Filesystem $disk, string $dir, string $url): void
    {
        $response = Http::timeout(60)->get($url);

        if ($response->failed()) {
            Log::warning("ExternalPost image download failed ({$response->status()}): {$url}");

            return;
        }

        try {
            $image = Image::decodeBinary($response->body());
        } catch (Throwable $e) {
            Log::warning("ExternalPost image download was not an image ({$e->getMessage()}): {$url}");

            return;
        }

        $filename = 'photo_'.md5($url).'.jpg';
        $disk->put($dir.'/'.$filename, (string) $image->encode(new JpegEncoder(quality: 90)));
    }
}
