<?php

namespace App\Traits;

use Illuminate\Support\Facades\Storage;

/**
 * Locate the original source images uploaded for a post on the `public` disk,
 * regardless of the naming scheme used across the platform's history
 * (`photo_*`, `*_front.jpg`, `original.jpg`, ...), excluding generated
 * thumbnails.
 */
trait CollectsPetSourcePhotos
{
    /**
     * @var list<string>
     */
    private array $generatedFiles = ['thumb.jpg', 'optimized.jpg', 'xsmall_thumb.jpg'];

    /**
     * Gather every distinct source image for a post, preferring the top-level
     * upload directory and falling back to the originals folder.
     *
     * @return list<string> Absolute paths, de-duplicated by content.
     */
    protected function collectSourcePhotos(string $token): array
    {
        $disk = Storage::disk('public');
        $directory = 'uploads/'.$token;

        if (! $disk->exists($directory)) {
            return [];
        }

        $sources = $this->pickSourceFiles($disk->files($directory));

        if (empty($sources)) {
            $sources = $this->pickSourceFiles($disk->files($directory.'/originals'));
        }

        $paths = [];
        $seen = [];
        foreach ($sources as $relativePath) {
            $absolutePath = $disk->path($relativePath);
            $hash = @md5_file($absolutePath);

            if ($hash === false || isset($seen[$hash])) {
                continue;
            }

            $seen[$hash] = true;
            $paths[] = $absolutePath;
        }

        return $paths;
    }

    /**
     * Filter a file list down to source images (excluding generated
     * thumbnails) sorted in natural order.
     *
     * @param  list<string>  $files
     * @return list<string>
     */
    protected function pickSourceFiles(array $files): array
    {
        $sources = array_filter($files, function (string $file): bool {
            $name = strtolower(basename($file));

            return str_ends_with($name, '.jpg')
                && ! in_array($name, $this->generatedFiles, true);
        });

        natsort($sources);

        return array_values($sources);
    }
}
