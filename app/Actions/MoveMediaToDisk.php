<?php

namespace App\Actions;

use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\MediaLibrary\Support\PathGenerator\PathGeneratorFactory;

/**
 * Relocates a media item, its conversions and its responsive variants between
 * disks, keeping the same media row.
 *
 * The media library's own move() creates a new record, which would break photo
 * ordering, the primary-photo choice and every logged reference to the old id.
 * Here the row survives and only its `disk` columns change, so restricting or
 * publishing an image is invisible to everything that points at it.
 */
class MoveMediaToDisk
{
    public function execute(Media $media, string $targetDisk): bool
    {
        $sourceDisks = array_values(array_unique(array_filter([
            $media->disk,
            $media->conversions_disk,
        ])));

        $sourceDisks = array_diff($sourceDisks, [$targetDisk]);

        if ($sourceDisks === []) {
            return true;
        }

        $directory = rtrim(PathGeneratorFactory::create($media)->getPath($media), '/');
        $moved = true;

        foreach ($sourceDisks as $sourceDisk) {
            $moved = $this->moveDirectory($sourceDisk, $targetDisk, $directory, $media) && $moved;
        }

        $media->disk = $targetDisk;
        $media->conversions_disk = $targetDisk;
        $media->save();

        return $moved;
    }

    private function moveDirectory(string $sourceDisk, string $targetDisk, string $directory, Media $media): bool
    {
        $from = Storage::disk($sourceDisk);
        $to = Storage::disk($targetDisk);

        if (! $from->exists($directory)) {
            logger()->warning('Media directory missing while moving disks', [
                'media_id' => $media->id,
                'directory' => $directory,
                'from' => $sourceDisk,
            ]);

            return false;
        }

        foreach ($from->allFiles($directory) as $path) {
            $stream = $from->readStream($path);

            if ($stream === null) {
                logger()->warning('Media file unreadable while moving disks', [
                    'media_id' => $media->id,
                    'path' => $path,
                ]);

                continue;
            }

            $to->writeStream($path, $stream);

            if (is_resource($stream)) {
                fclose($stream);
            }
        }

        $from->deleteDirectory($directory);

        return true;
    }
}
