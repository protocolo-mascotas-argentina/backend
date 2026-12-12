<?php

namespace App\Actions;

use Exception;
use Intervention\Image\Image as InterventionImage;
use Intervention\Image\Laravel\Facades\Image;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class ApplyMediaWatermark
{
    protected string $watermarkPath;

    public function __construct()
    {
        $this->watermarkPath = storage_path('app/watermark/watermark.png');
    }

    /**
     * Apply tiled watermark to a media item and its conversions.
     */
    public function execute(Media $media): bool
    {
        if (! file_exists($this->watermarkPath)) {
            logger()->warning("Watermark file not found at {$this->watermarkPath}");

            return false;
        }

        try {
            // Apply watermark to the original file
            $originalPath = $media->getPath();
            if (file_exists($originalPath)) {
                $this->applyWatermarkToFile($originalPath);
                logger()->info("Watermark applied to original: {$originalPath}");
            }

            // Apply watermark to all generated conversions
            $conversions = $media->getGeneratedConversions();
            foreach ($conversions as $conversionName => $isGenerated) {
                if ($isGenerated) {
                    $conversionPath = $media->getPath($conversionName);
                    if (file_exists($conversionPath)) {
                        $this->applyWatermarkToFile($conversionPath);
                        logger()->info("Watermark applied to conversion '{$conversionName}': {$conversionPath}");
                    }
                }
            }

            return true;
        } catch (Exception $e) {
            logger()->error('Failed to apply watermark to media: '.$e->getMessage(), [
                'media_id' => $media->id,
                'exception' => $e,
            ]);

            return false;
        }
    }

    /**
     * Apply tiled watermark to an image file.
     */
    protected function applyWatermarkToFile(string $filePath): void
    {
        $image = Image::decodePath($filePath);

        // Skip very small images
        if ($image->width() < 150 || $image->height() < 150) {
            return;
        }

        $this->applyTiledWatermark($image);

        // Save the watermarked image back to the file
        $image->save($filePath, quality: 85);
    }

    /**
     * Apply tiled watermark with opacity and rotation.
     */
    protected function applyTiledWatermark(InterventionImage $image): void
    {
        $baseWatermark = Image::decodePath($this->watermarkPath)
            ->scaleDown(width: 300)
            ->rotate(45, 'ffffff00');

        $imgWidth = $image->width();
        $imgHeight = $image->height();
        $wmWidth = $baseWatermark->width();
        $wmHeight = $baseWatermark->height();
        $spacing = 5;

        for ($x = 0; $x < $imgWidth; $x += $wmWidth + $spacing) {
            for ($y = 0; $y < $imgHeight; $y += $wmHeight + $spacing) {
                $image->insert($baseWatermark, $x, $y, 'top-left', 0.22);
            }
        }
    }
}
