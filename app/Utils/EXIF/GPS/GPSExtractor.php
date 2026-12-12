<?php

namespace App\Utils\EXIF\GPS;

use App\Utils\EXIF\ExifReaderInterface;

class GPSExtractor
{
    private $exifReader;

    public function __construct(ExifReaderInterface $exifReader)
    {
        $this->exifReader = $exifReader;
    }

    public function getGPS(string $imagePath): ?array
    {
        $exif = $this->exifReader->readExifData($imagePath);

        if (empty($exif) || ! isset($exif['GPS'])) {
            return null; // No GPS data found
        }

        $gps = $exif['GPS'];

        if (
            ! isset($gps['GPSLatitude'], $gps['GPSLatitudeRef'], $gps['GPSLongitude'], $gps['GPSLongitudeRef']) ||
            empty($gps['GPSLatitude']) || empty($gps['GPSLongitude'])
        ) {
            return null;
        }

        $latitude = $this->gps2Num($gps['GPSLatitude'], $gps['GPSLatitudeRef']);
        $longitude = $this->gps2Num($gps['GPSLongitude'], $gps['GPSLongitudeRef']);

        return ['latitude' => $latitude, 'longitude' => $longitude];
    }

    private function gps2Num($coordPart, $ref): float
    {
        $degrees = count($coordPart) > 0 ? $this->toFloat($coordPart[0]) : 0;
        $minutes = count($coordPart) > 1 ? $this->toFloat($coordPart[1]) : 0;
        $seconds = count($coordPart) > 2 ? $this->toFloat($coordPart[2]) : 0;

        $float = $degrees + ($minutes / 60) + ($seconds / 3600);
        if ($ref == 'S' || $ref == 'W') {
            $float *= -1;
        }

        return $float;
    }

    private function toFloat($part): float
    {
        $num = explode('/', $part);

        if (count($num) === 2) {
            $denominator = floatval($num[1]);
            if ($denominator == 0.0) {
                return 0.0; // Avoid division by zero
            }

            return floatval($num[0]) / $denominator;
        }

        return is_numeric($num[0]) ? (float) $num[0] : 0.0;
    }
}
