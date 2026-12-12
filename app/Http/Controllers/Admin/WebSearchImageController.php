<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\WebSearchImage;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Proxies a web-search result image through the app so operators get a reliable
 * preview even when the source CDN blocks browser hotlinking. Only images already
 * stored from a search (referenced by id) are fetched — never an arbitrary URL —
 * and the bytes are cached on disk so each source is fetched at most once.
 */
class WebSearchImageController extends Controller
{
    private const MAX_BYTES = 8 * 1024 * 1024;

    private const CACHE_DIR = 'web-search-images';

    public function show(WebSearchImage $webSearchImage): Response
    {
        $disk = Storage::disk('local');
        $path = self::CACHE_DIR.'/'.$webSearchImage->id;

        if (! $disk->exists($path) && ! $this->fetch($webSearchImage->image_url, $disk, $path)) {
            return response('', 404);
        }

        $mime = $disk->exists($path.'.mime') ? trim($disk->get($path.'.mime')) : 'image/jpeg';

        return response($disk->get($path), 200, [
            'Content-Type' => $mime,
            'Cache-Control' => 'private, max-age=604800',
        ]);
    }

    private function fetch(string $url, Filesystem $disk, string $path): bool
    {
        if (! preg_match('#^https?://#i', $url)) {
            return false;
        }

        try {
            $response = Http::timeout(10)
                ->withHeaders([
                    'User-Agent' => 'Mozilla/5.0 (compatible; MisionMascotaBot/1.0)',
                    'Accept' => 'image/avif,image/webp,image/*,*/*;q=0.8',
                ])
                ->get($url);

            $contentType = trim(explode(';', (string) $response->header('Content-Type'))[0]);

            if ($response->failed() || ! str_starts_with($contentType, 'image/')) {
                return false;
            }

            $body = $response->body();

            if ($body === '' || strlen($body) > self::MAX_BYTES) {
                return false;
            }

            $disk->put($path, $body);
            $disk->put($path.'.mime', $contentType);

            return true;
        } catch (\Throwable $e) {
            Log::warning('WebSearchImageController failed to fetch image: '.$e->getMessage());

            return false;
        }
    }
}
