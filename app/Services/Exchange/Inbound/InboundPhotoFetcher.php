<?php

namespace App\Services\Exchange\Inbound;

use App\Services\Process\ProcessFormSubmission;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Encoders\JpegEncoder;
use Intervention\Image\Laravel\Facades\Image;
use Throwable;

/**
 * Downloads the photos of a pushed case into the event's staging folder, named
 * `photo_<md5>.jpg` like any upload, for
 * {@see ProcessFormSubmission::attachStagedPhotosToPet()}.
 *
 * The urls come from outside, so each one is fetched over https only, from a
 * host that resolves to a public address (pinned for the connection, so DNS
 * can't change its answer in between), without following redirects, within a
 * size cap, and kept only if the bytes decode as an image.
 */
class InboundPhotoFetcher
{
    public function __construct(private PublicHostResolver $resolver) {}

    /**
     * Replaces the staged photos of the folder with the ones at the urls.
     *
     * @param  list<string>  $urls
     * @return int how many photos were staged
     */
    public function fetch(array $urls, string $eventId): int
    {
        $disk = Storage::disk('public');
        $dir = 'uploads/'.$eventId;

        $images = [];

        foreach (array_unique($urls) as $url) {
            if (($jpeg = $this->download($url)) !== null) {
                $images[$url] = $jpeg;
            }
        }

        if ($images === []) {
            return 0;
        }

        foreach ($disk->files($dir) as $file) {
            if (preg_match('/\/photo_[a-f0-9]{32}\.jpg$/', '/'.$file)) {
                $disk->delete($file);
            }
        }

        foreach ($images as $url => $jpeg) {
            $disk->put($dir.'/photo_'.md5($url).'.jpg', $jpeg);
        }

        return count($images);
    }

    /**
     * The photo as a jpeg, or null when it can't be fetched safely.
     */
    private function download(string $url): ?string
    {
        $parts = parse_url($url);
        $host = $parts['host'] ?? null;

        if (($parts['scheme'] ?? null) !== 'https' || ! is_string($host) || isset($parts['user']) || ! in_array($parts['port'] ?? 443, [443], true)) {
            return $this->skip($url, 'not a plain https url');
        }

        $address = $this->resolver->publicAddress($host);

        if ($address === null) {
            return $this->skip($url, 'host is not public');
        }

        $maxBytes = (int) config('biz.exchange.inbound.photo_max_bytes');

        try {
            $response = Http::withOptions([
                'allow_redirects' => false,
                'curl' => [CURLOPT_RESOLVE => ["{$host}:443:{$address}"]],
            ])->connectTimeout(5)->timeout(20)->get($url);
        } catch (Throwable $e) {
            return $this->skip($url, $e->getMessage());
        }

        if (! $response->successful()) {
            return $this->skip($url, 'status '.$response->status());
        }

        if (strlen($response->body()) > $maxBytes) {
            return $this->skip($url, 'too large');
        }

        try {
            $image = Image::decodeBinary($response->body());
            $image->scaleDown(width: 1600);

            return (string) $image->encode(new JpegEncoder(quality: 85));
        } catch (Throwable $e) {
            return $this->skip($url, 'not an image');
        }
    }

    private function skip(string $url, string $why): null
    {
        Log::warning("MEIDAM inbound photo skipped ({$why}): {$url}");

        return null;
    }
}
