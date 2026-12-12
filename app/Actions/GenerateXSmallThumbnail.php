<?php

namespace App\Actions;

use Exception;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Encoders\JpegEncoder;
use Intervention\Image\Laravel\Facades\Image;

class GenerateXSmallThumbnail
{
    /**
     * Generate an extra-small square thumbnail for marquee widgets.
     */
    public function execute(string $directory, int $size = 72): bool
    {
        $sourceFile = $this->findSourceFile($directory);

        if (! $sourceFile) {
            return false;
        }

        $fullPath = Storage::path($sourceFile);
        $xsmallPath = $directory.'/xsmall_thumb.jpg';

        try {
            $image = Image::decodePath($fullPath)->cover($size, $size);

            Storage::put($xsmallPath, (string) $image->encode(new JpegEncoder(quality: 60, progressive: true)));

            return true;
        } catch (Exception $e) {
            logger()->error('XSmall thumbnail generation failed: '.$e->getMessage(), [
                'directory' => $directory,
            ]);

            return false;
        }
    }

    protected function findSourceFile(string $directory): ?string
    {
        $thumbPath = $directory.'/thumb.jpg';
        if (Storage::exists($thumbPath)) {
            return $thumbPath;
        }

        $optimizedPath = $directory.'/optimized.jpg';
        if (Storage::exists($optimizedPath)) {
            return $optimizedPath;
        }

        $files = Storage::files($directory);
        $jpgFiles = array_filter($files, function ($file) {
            $filename = strtolower(basename($file));

            return substr($filename, -4) === '.jpg'
                && $filename !== 'xsmall_thumb.jpg';
        });

        return empty($jpgFiles) ? null : reset($jpgFiles);
    }
}
