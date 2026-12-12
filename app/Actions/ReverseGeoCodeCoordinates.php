<?php

namespace App\Actions;

use Illuminate\Support\Facades\Cache;
use Spatie\Geocoder\Facades\Geocoder;

class ReverseGeoCodeCoordinates
{
    public function execute(float $latitude, float $longitude): ?array
    {
        $key = 'REVERSE_GEOCODING_'.md5($latitude.'_'.$longitude);

        return Cache::remember($key, 60 * 60 * 24 * 30, function () use ($latitude, $longitude) {
            $result = Geocoder::getAddressForCoordinates($latitude, $longitude);

            if (empty($result) || ! isset($result['formatted_address'])) {
                return null;
            }

            return $result;
        });
    }
}
