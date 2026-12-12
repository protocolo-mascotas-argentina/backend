<?php

namespace App\Services\Feed;

use App\Models\Pet;
use App\Utils\Enums\Species;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * What a visitor chose to see on the front wall and the /listado pages: one
 * species or both, and optionally only the cases within a radius of where
 * they are. Both read the same cookie, so a choice follows the visitor.
 *
 * Remembered per device in a plain cookie the page script writes, so the
 * server renders the filtered wall on first paint. The cookie holds the
 * position rounded to two decimals (about 1 km) and nothing else.
 */
final class WallFilters
{
    public const COOKIE = 'mm_wall';

    /** @var array<int, int> */
    public const RADII_KM = [5, 10, 25, 50, 150];

    public const DEFAULT_RADIUS_KM = 25;

    public function __construct(
        public readonly ?Species $species = null,
        public readonly bool $nearby = false,
        public readonly int $radiusKm = self::DEFAULT_RADIUS_KM,
        public readonly ?float $latitude = null,
        public readonly ?float $longitude = null,
    ) {}

    public static function none(): self
    {
        return new self;
    }

    public static function fromRequest(Request $request): self
    {
        $raw = $request->cookie(self::COOKIE);

        return is_string($raw) ? self::fromCookie($raw) : self::none();
    }

    /**
     * Reads the cookie leniently: anything malformed falls back to the
     * unfiltered wall rather than an error.
     */
    public static function fromCookie(string $raw): self
    {
        $data = json_decode($raw, true);

        if (! is_array($data)) {
            return self::none();
        }

        $species = Species::tryFrom(is_string($data['s'] ?? null) ? $data['s'] : '');
        if (! in_array($species, Species::concrete(), true)) {
            $species = null;
        }

        $radius = is_numeric($data['r'] ?? null) ? (int) $data['r'] : self::DEFAULT_RADIUS_KM;
        if (! in_array($radius, self::RADII_KM, true)) {
            $radius = self::DEFAULT_RADIUS_KM;
        }

        $latitude = self::coordinate($data['lat'] ?? null, 90);
        $longitude = self::coordinate($data['lng'] ?? null, 180);
        $nearby = ! empty($data['z']) && $latitude !== null && $longitude !== null;

        return new self(
            species: $species,
            nearby: $nearby,
            radiusKm: $radius,
            latitude: $nearby ? $latitude : null,
            longitude: $nearby ? $longitude : null,
        );
    }

    public function isFiltered(): bool
    {
        return $this->species !== null || $this->nearby;
    }

    /**
     * Narrows a post query to the visitor's species and circle. Species is
     * the pet's, never the post's legacy column; a post whose place has no
     * coordinates is never "near".
     *
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public function apply(Builder $query): Builder
    {
        if ($this->species !== null) {
            $species = $this->species->value;

            $query->whereHasMorph('petable', [Pet::class], fn (Builder $pet) => $pet->where('species', $species));
        }

        if ($this->nearby && $this->latitude !== null && $this->longitude !== null) {
            $latitude = $this->latitude;
            $longitude = $this->longitude;
            $radiusKm = (float) $this->radiusKm;
            $latDelta = $radiusKm / 111.0;
            $lngDelta = $radiusKm / max(1.0, 111.0 * cos(deg2rad($latitude)));

            $query->whereHas('location', fn (Builder $location) => $location
                ->whereNotNull('lat')
                ->whereNotNull('lng')
                ->whereBetween('lat', [$latitude - $latDelta, $latitude + $latDelta])
                ->whereBetween('lng', [$longitude - $lngDelta, $longitude + $lngDelta])
                ->whereRaw(
                    '6371 * ACOS(LEAST(1, COS(RADIANS(?)) * COS(RADIANS(lat)) * COS(RADIANS(lng) - RADIANS(?)) + SIN(RADIANS(?)) * SIN(RADIANS(lat)))) <= ?',
                    [$latitude, $longitude, $latitude, $radiusKm]
                ));
        }

        return $query;
    }

    /**
     * A short, stable fragment for cache keys of filtered results.
     */
    public function cacheKey(): string
    {
        $species = $this->species->value ?? 'all';

        if (! $this->nearby) {
            return "s_{$species}";
        }

        return "s_{$species}:z_{$this->radiusKm}_{$this->latitude}_{$this->longitude}";
    }

    /**
     * The state the page script starts from.
     *
     * @return array{species: string, nearby: bool, radius: int, lat: ?float, lng: ?float, radii: array<int, int>}
     */
    public function toClient(): array
    {
        return [
            'radii' => self::RADII_KM,
            'species' => $this->species->value ?? '',
            'nearby' => $this->nearby,
            'radius' => $this->radiusKm,
            'lat' => $this->latitude,
            'lng' => $this->longitude,
        ];
    }

    private static function coordinate(mixed $value, int $limit): ?float
    {
        if (! is_numeric($value)) {
            return null;
        }

        $value = round((float) $value, 2);

        if (abs($value) > $limit || $value == 0.0) {
            return null;
        }

        return $value;
    }
}
