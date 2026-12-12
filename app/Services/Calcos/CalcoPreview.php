<?php

namespace App\Services\Calcos;

use App\Models\CalcoModelVersion;
use Illuminate\Support\Facades\Storage;

/**
 * A small WebP sample of a calco master for the public page: far below print
 * resolution and stamped "MUESTRA" across, so a screenshot of the drawing
 * can't stand in for the real file. It is built the first time it is asked
 * for and kept next to the master.
 */
class CalcoPreview
{
    public const WIDTH_PX = 360;

    public const WATERMARK = 'MUESTRA';

    /**
     * Part of the cached file name, so changing how samples look replaces the
     * ones already built instead of serving stale copies.
     */
    public const FILENAME = 'muestra-360-suave.webp';

    private const ANGLE = 30;

    public function path(CalcoModelVersion $version): string
    {
        $path = dirname($version->path).'/'.self::FILENAME;
        $disk = Storage::disk(CalcoModelVersion::DISK);

        if ($disk->exists($path)) {
            return $path;
        }

        $master = imagecreatefromstring((string) $disk->get($version->path));
        $sample = imagescale($master, self::WIDTH_PX);
        imagealphablending($sample, true);
        $this->stamp($sample);

        ob_start();
        imagewebp($sample, null, 80);
        $disk->put($path, (string) ob_get_clean());

        return $path;
    }

    /**
     * Repeats the watermark in diagonal rows over the whole sample, faint
     * enough to read the design through it.
     */
    private function stamp(\GdImage $image): void
    {
        $font = base_path('vendor/dompdf/dompdf/lib/fonts/DejaVuSans-Bold.ttf');
        $width = imagesx($image);
        $height = imagesy($image);
        $size = (int) round($width / 11);
        $color = imagecolorallocatealpha($image, 220, 38, 38, 106);

        $box = imagettfbbox($size, 0, $font, self::WATERMARK);
        $textWidth = $box[2] - $box[0];
        $stepX = $textWidth + $size * 2;
        $stepY = $size * 4;

        for ($y = -$height; $y < $height * 2; $y += $stepY) {
            $offset = (int) (($y / $stepY) % 2) * (int) ($stepX / 2);
            for ($x = -$width + $offset; $x < $width * 2; $x += $stepX) {
                imagettftext($image, $size, self::ANGLE, $x, $y, $color, $font, self::WATERMARK);
            }
        }
    }
}
