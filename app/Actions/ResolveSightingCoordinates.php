<?php

namespace App\Actions;

use App\Utils\EXIF\GPS\GPSExtractor;
use Exception;

/**
 * Finds where a sighting photo was taken.
 *
 * The browser now reads the coordinates off the original file and posts them
 * along with the form, because the photo is shrunk before it is uploaded and
 * the shrink drops EXIF. Photos that arrive untouched — an older page, a
 * browser that could not parse the tags — still get read here.
 */
class ResolveSightingCoordinates
{
    public function __construct(private GPSExtractor $gpsExtractor) {}

    /**
     * @return array{latitude: float, longitude: float, source: string}|null
     */
    public function execute(mixed $reportedLatitude, mixed $reportedLongitude, ?string $photoPath): ?array
    {
        if (is_numeric($reportedLatitude) && is_numeric($reportedLongitude)) {
            return [
                'latitude' => (float) $reportedLatitude,
                'longitude' => (float) $reportedLongitude,
                'source' => 'browser',
            ];
        }

        if ($photoPath === null) {
            return null;
        }

        try {
            $gps = $this->gpsExtractor->getGPS($photoPath);
        } catch (Exception $e) {
            logger()->warning("Failed to retrieve GPS DATA {$e->getMessage()}");

            return null;
        }

        if ($gps === null) {
            return null;
        }

        return [
            'latitude' => (float) $gps['latitude'],
            'longitude' => (float) $gps['longitude'],
            'source' => 'exif',
        ];
    }
}
