<?php

namespace App\Services\Process\Geo;

use App\Models\Location;
use Closure;
use Illuminate\Database\Eloquent\Builder;

/**
 * A square box drawn around a point, wide enough to contain a circle of the
 * given radius.
 *
 * The geofence scope filters on a haversine expression in a HAVING clause,
 * which MySQL can only evaluate row by row. Narrowing the query to this box
 * first lets the locations(lat, lng) index throw away most of the table before
 * any trigonometry runs.
 */
class BoundingBox
{
    /**
     * Degrees of latitude per kilometre, near enough anywhere on the globe.
     */
    private const KM_PER_LATITUDE_DEGREE = 111.0;

    /**
     * Below this cosine the longitude span collapses towards the poles and the
     * box would grow without bound, so it is widened to the whole globe.
     */
    private const POLAR_COSINE_FLOOR = 0.0001;

    private function __construct(
        public readonly float $latitude,
        public readonly float $longitude,
        public readonly float $radiusKm,
        public readonly float $latitudeDelta,
        public readonly float $longitudeDelta,
    ) {}

    public static function around(float $latitude, float $longitude, float $radiusKm): self
    {
        $cosineOfLatitude = cos(deg2rad($latitude));

        return new self(
            $latitude,
            $longitude,
            $radiusKm,
            $radiusKm / self::KM_PER_LATITUDE_DEGREE,
            $cosineOfLatitude > self::POLAR_COSINE_FLOOR
                ? $radiusKm / (self::KM_PER_LATITUDE_DEGREE * $cosineOfLatitude)
                : 180.0,
        );
    }

    /**
     * A constraint for whereHas('location', ...).
     *
     * @return Closure(Builder<Location>): Builder<Location>
     */
    public function constraint(): Closure
    {
        return $this->constrain(...);
    }

    /**
     * Narrow a locations query to the box so the locations(lat, lng) index can
     * be used, then geofence it to the exact circle.
     *
     * @param  Builder<Location>  $query
     * @return Builder<Location>
     */
    public function constrain(Builder $query): Builder
    {
        return $query
            ->whereBetween('lat', [
                $this->latitude - $this->latitudeDelta,
                $this->latitude + $this->latitudeDelta,
            ])
            ->whereBetween('lng', [
                $this->longitude - $this->longitudeDelta,
                $this->longitude + $this->longitudeDelta,
            ])
            ->geofence($this->latitude, $this->longitude, 0, $this->radiusKm);
    }
}
