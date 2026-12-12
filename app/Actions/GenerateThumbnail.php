<?php

namespace App\Actions;

use Exception;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Encoders\JpegEncoder;
use Intervention\Image\Image as InterventionImage;
use Intervention\Image\Laravel\Facades\Image;

class GenerateThumbnail
{
    protected string $watermarkPath;

    public function __construct()
    {
        $this->watermarkPath = storage_path('app/watermark/watermark.png');
    }

    /**
     * Generate both thumbnail and optimized images.
     */
    public function execute(string $directory, int $thumbWidth = 500, int $thumbHeight = 350): bool
    {
        $files = Storage::files($directory);

        $jpgFiles = array_filter($files, function ($file) {
            $filename = strtolower(basename($file));

            return substr($filename, -4) === '.jpg'
                && $filename !== 'thumb.jpg'
                && $filename !== 'optimized.jpg';
        });

        logger()->info("Watermarking picture: DIR='{$directory}'", ['files' => $jpgFiles]);

        if (empty($jpgFiles)) {
            return false;
        }

        $firstJpgFile = reset($jpgFiles);
        $fullPath = Storage::path($firstJpgFile);

        logger()->info('Storing original');
        $this->storeOriginal($firstJpgFile, $directory);

        $thumbPath = $directory.'/thumb.jpg';
        $optimizedPath = $directory.'/optimized.jpg';

        logger()->info('Generating thumbnail');
        $this->generateThumbnail($fullPath, $thumbPath, $thumbWidth, $thumbHeight);
        logger()->info('Generating optimized');
        $this->generateOptimized($fullPath, $optimizedPath);

        return true;
    }

    protected function storeOriginal(string $filePath, string $directory): void
    {
        $originalDir = $directory.'/originals';

        if (! Storage::exists($originalDir)) {
            Storage::makeDirectory($originalDir);
        }

        $originalFilePath = $originalDir.'/'.basename($filePath);
        Storage::copy($filePath, $originalFilePath);
    }

    protected function generateThumbnail(string $inputPath, string $thumbPath, int $width, int $height): void
    {
        try {
            $image = Image::decodePath($inputPath)->scaleDown($width, $height);

            $this->applyTiledWatermark($image);

            Storage::put($thumbPath, (string) $image->encode(new JpegEncoder(quality: 85, progressive: true)));
        } catch (Exception $e) {
            logger()->error('Thumbnail generation failed: '.$e->getMessage());
        }
    }

    protected function generateOptimized(string $inputPath, string $optimizedPath): void
    {
        try {
            $image = Image::decodePath($inputPath)->scaleDown(1200, 800);

            $this->cropBorders($image, 10); // Crop from each edge
            $this->applyTiledWatermark($image);

            Storage::put($optimizedPath, (string) $image->encode(new JpegEncoder(quality: 85, progressive: true)));
        } catch (Exception $e) {
            logger()->error('Optimized image generation failed: '.$e->getMessage());
        }
    }

    /**
     * Crop fixed border width from all sides.
     */
    protected function cropBorders(InterventionImage $image, int $margin): void
    {
        $newWidth = $image->width() - ($margin * 2);
        $newHeight = $image->height() - ($margin * 2);

        if ($newWidth > 0 && $newHeight > 0) {
            $image->crop($newWidth, $newHeight, $margin, $margin);
        }
    }

    /**
     * Tiled watermark with opacity and optional rotation.
     */
    protected function applyTiledWatermark(InterventionImage $image): void
    {
        if (! file_exists($this->watermarkPath)) {
            logger()->warning("Watermark file not found at {$this->watermarkPath}");

            return;
        }

        if ($image->width() < 150 || $image->height() < 150) {
            return;
        }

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
