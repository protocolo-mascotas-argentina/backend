<?php

namespace App\Services\QuickSearch;

use App\Actions\GeoCodeAddressString;
use App\Utils\Enums\Species;
use Spatie\Geocoder\Geocoder;

/**
 * Finds where a search is centred and how wide it should reach.
 *
 * The radius follows what the geocoder found: a barrio's viewport is a few
 * kilometres across, a whole town's is many more, so half the viewport's
 * diagonal is a fair reach. Cats rarely stray as far as dogs, so their radius
 * is smaller.
 */
class PlaceResolver
{
    public const MIN_RADIUS_KM = 2.0;

    public const MAX_RADIUS_KM = 50.0;

    public const DEFAULT_RADIUS_KM = 5.0;

    private const CAT_FACTOR = 0.6;

    private const COUNTRY = 'Argentina';

    public function __construct(private GeoCodeAddressString $geoCoder) {}

    /**
     * @return array{lat: float, lng: float, radius_km: float, label: ?string}|null
     */
    public function resolve(?string $place, ?string $species): ?array
    {
        if ($place === null || trim($place) === '') {
            return null;
        }

        try {
            $geodata = (array) $this->geoCoder->execute($place.', '.self::COUNTRY);
        } catch (\Throwable $e) {
            logger()->warning('Quick search geocoding failed: '.$e->getMessage());

            return null;
        }

        $lat = (float) ($geodata['lat'] ?? 0);
        $lng = (float) ($geodata['lng'] ?? 0);

        if (($geodata['accuracy'] ?? null) === Geocoder::RESULT_NOT_FOUND || ($lat === 0.0 && $lng === 0.0)) {
            return null;
        }

        return [
            'lat' => $lat,
            'lng' => $lng,
            'radius_km' => $this->radiusFor($geodata['viewport'] ?? null, $species),
            'label' => isset($geodata['formatted_address']) ? (string) $geodata['formatted_address'] : null,
        ];
    }

    public function radiusFor(mixed $viewport, ?string $species): float
    {
        $radius = self::DEFAULT_RADIUS_KM;

        $viewport = is_object($viewport) ? json_decode((string) json_encode($viewport), true) : $viewport;

        if (is_array($viewport) && isset($viewport['northeast']['lat'], $viewport['southwest']['lat'])) {
            $radius = self::haversineKm(
                (float) $viewport['northeast']['lat'],
                (float) $viewport['northeast']['lng'],
                (float) $viewport['southwest']['lat'],
                (float) $viewport['southwest']['lng'],
            ) / 2;
        }

        if ($species === Species::CAT->value) {
            $radius *= self::CAT_FACTOR;
        }

        return round(max(self::MIN_RADIUS_KM, min(self::MAX_RADIUS_KM, $radius)), 1);
    }

    public static function haversineKm(float $latA, float $lngA, float $latB, float $lngB): float
    {
        $dLat = deg2rad($latB - $latA);
        $dLng = deg2rad($lngB - $lngA);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($latA)) * cos(deg2rad($latB)) * sin($dLng / 2) ** 2;

        return 6371 * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}
