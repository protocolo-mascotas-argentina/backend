<?php

namespace App\Actions;

use App\Models\Location;
use Illuminate\Support\Facades\Cache;
use Spatie\Geocoder\Facades\Geocoder;

class GeoCodeLocation
{
    public function execute(Location $location)
    {
        $key = 'GEOCODING_'.$location->geocoderAddress;

        return Cache::remember($key, 60 * 60 * 24 * 30, function () use ($location) {
            return Geocoder::getCoordinatesForAddress($location->geocoderAddress);
        });
    }
}
