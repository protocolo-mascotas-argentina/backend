<?php

namespace App\Services\Poster;

use App\Models\Pet;
use Illuminate\Support\Facades\Storage;

/**
 * Copies a pet case's photos (up to 3) into local temp files so the poster
 * renderers can read them regardless of which storage disk backs the media.
 *
 * The caller owns the returned paths and must delete them when finished.
 */
class PetPhotoMaterializer
{
    /**
     * @return array<int, string> absolute paths to temp copies of the photos
     */
    public function materialize(Pet $pet, int $limit = 3): array
    {
        if ($pet->hasInvalidPhoto()) {
            return [];
        }

        $paths = [];

        foreach ($pet->publicPhotos()->take($limit) as $item) {
            $source = Storage::disk($item->disk)->readStream($item->getPathRelativeToRoot());
            if ($source === null) {
                continue;
            }

            $temp = tempnam(sys_get_temp_dir(), 'poster_');
            if ($temp === false) {
                fclose($source);

                continue;
            }

            $destination = fopen($temp, 'wb');
            stream_copy_to_stream($source, $destination);
            fclose($source);
            fclose($destination);

            $paths[] = $temp;
        }

        if ($paths !== []) {
            return $paths;
        }

        $post = $pet->getPostModel();
        $legacy = $post !== null && method_exists($post, 'getPictureFile') ? $post->getPictureFile() : null;
        if (is_string($legacy) && file_exists($legacy)) {
            $temp = tempnam(sys_get_temp_dir(), 'poster_');
            if ($temp !== false && copy($legacy, $temp)) {
                $paths[] = $temp;
            }
        }

        return $paths;
    }

    /**
     * Delete temp files previously returned by {@see self::materialize()}.
     *
     * @param  array<int, string>  $paths
     */
    public function cleanup(array $paths): void
    {
        foreach ($paths as $path) {
            if (file_exists($path)) {
                @unlink($path);
            }
        }
    }
}
