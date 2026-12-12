<?php

namespace App\Actions;

use Illuminate\Support\Facades\Cache;
use Spatie\Geocoder\Facades\Geocoder;

class GeoCodeAddressString
{
    public function execute(string $address)
    {
        $key = 'GEOCODING_'.md5(trim($address));

        return Cache::remember($key, 60 * 60 * 24 * 30, function () use ($address) {
            return Geocoder::getCoordinatesForAddress($address);
        });
    }
}
