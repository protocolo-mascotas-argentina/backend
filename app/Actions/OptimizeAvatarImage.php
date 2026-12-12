<?php

namespace App\Actions;

use Intervention\Image\Encoders\JpegEncoder;
use Intervention\Image\Laravel\Facades\Image;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class OptimizeAvatarImage
{
    /**
     * Optimize an avatar image to lightweight JPG format.
     *
     * @param  string  $sourcePath  Full path to the source image
     * @param  string  $outputPath  Full path where optimized image will be saved
     * @param  int  $maxWidth  Maximum width for the optimized image
     * @param  int  $quality  JPG quality (0-100)
     * @return bool Success status
     */
    public function optimizeFile(string $sourcePath, string $outputPath, int $maxWidth = 800, int $quality = 85): bool
    {
        try {
            if (! file_exists($sourcePath)) {
                logger()->error("Source file not found: {$sourcePath}");

                return false;
            }

            $image = Image::decodePath($sourcePath);

            // Resize if width exceeds maximum
            if ($image->width() > $maxWidth) {
                $image->scaleDown(width: $maxWidth);
            }

            // Save to output path
            $outputDir = dirname($outputPath);
            if (! is_dir($outputDir)) {
                mkdir($outputDir, 0755, true);
            }

            // Save as progressive JPG with specified quality
            $image->save($outputPath, quality: $quality, progressive: true);

            logger()->info('Avatar optimized successfully', [
                'source' => $sourcePath,
                'output' => $outputPath,
                'original_size' => filesize($sourcePath),
                'optimized_size' => filesize($outputPath),
            ]);

            return true;
        } catch (\Exception $e) {
            logger()->error("Avatar optimization failed: {$e->getMessage()}", [
                'source' => $sourcePath,
                'output' => $outputPath,
                'exception' => $e,
            ]);

            return false;
        }
    }

    /**
     * Optimize a Media Library media item.
     *
     * @param  Media  $media  The media item to optimize
     * @param  int  $maxWidth  Maximum width for the optimized image
     * @param  int  $quality  JPG quality (0-100)
     * @return bool Success status
     */
    public function optimizeMedia(Media $media, int $maxWidth = 800, int $quality = 85): bool
    {
        try {
            $sourcePath = $media->getPath();

            if (! file_exists($sourcePath)) {
                logger()->error('Media file not found', ['media_id' => $media->id]);

                return false;
            }

            $originalSize = filesize($sourcePath);

            // Create optimized version
            $image = Image::decodePath($sourcePath);

            // Resize if width exceeds maximum
            if ($image->width() > $maxWidth) {
                $image->scaleDown(width: $maxWidth);
            }

            // Encode as progressive JPG with specified quality
            $encodedImage = (string) $image->encode(new JpegEncoder(quality: $quality, progressive: true));

            // Create temporary file
            $tempPath = sys_get_temp_dir().'/'.uniqid('avatar_').'.'.'jpg';
            file_put_contents($tempPath, $encodedImage);

            $optimizedSize = filesize($tempPath);

            // Update media with optimized version
            $media->name = pathinfo($media->file_name, PATHINFO_FILENAME);
            $media->file_name = pathinfo($media->file_name, PATHINFO_FILENAME).'.jpg';
            $media->mime_type = 'image/jpeg';
            $media->size = $optimizedSize;

            // Copy optimized file to media location
            copy($tempPath, $sourcePath);

            // Clean up temp file
            unlink($tempPath);

            $media->save();

            // Regenerate responsive images and conversions
            $media->manipulations = [];
            $media->save();

            logger()->info('Media optimized successfully', [
                'media_id' => $media->id,
                'original_size' => $originalSize,
                'optimized_size' => $optimizedSize,
                'savings' => $originalSize - $optimizedSize,
                'savings_percent' => round((($originalSize - $optimizedSize) / $originalSize) * 100, 2),
            ]);

            return true;
        } catch (\Exception $e) {
            logger()->error("Media optimization failed: {$e->getMessage()}", [
                'media_id' => $media->id ?? null,
                'exception' => $e,
            ]);

            return false;
        }
    }
}
