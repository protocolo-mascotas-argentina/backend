<?php

namespace App\Traits;

trait HasGeoCoordinates
{
    /**
     * Return geocoords latitude.
     *
     * @return string Latitude
     */
    public function getLat()
    {
        return $this->attributes['lat'];
    }

    /**
     * Return geocoords longitude.
     *
     * @return string Longitude
     */
    public function getLng()
    {
        return $this->attributes['lng'];
    }

    /**
     * Get geocoordinates as string lat,lon pair.
     *
     * @return string|false lat,lon pair or false if any of the attributes is not available
     */
    public function getCoordinates()
    {
        $lat = $this->attributes['lat'];
        $lon = $this->attributes['lng'];

        if ($lat && $lon) {
            return (string) $this->attributes['lat'].','.$this->attributes['lng'];
        }

        return false;
    }
}
