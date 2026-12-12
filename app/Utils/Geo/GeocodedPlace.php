<?php

namespace App\Utils\Geo;

use Illuminate\Support\Str;

/**
 * Locality and province read from a Google geocoder result's
 * `address_components`, the province named as in `biz.geo.states`.
 */
final class GeocodedPlace
{
    public function __construct(
        public readonly ?string $city,
        public readonly ?string $state,
    ) {}

    /**
     * @param  array<string, mixed>|null  $result  A result from Spatie's Geocoder.
     */
    public static function fromGeocoderResult(?array $result): self
    {
        $components = collect($result['address_components'] ?? [])
            ->map(fn ($component) => (array) $component);

        $named = fn (string $type): ?string => $components
            ->first(fn (array $component) => in_array($type, $component['types'] ?? [], true))['long_name'] ?? null;

        $city = $named('locality') ?? $named('administrative_area_level_2');

        return new self(
            filled($city) ? $city : null,
            self::province($named('administrative_area_level_1')),
        );
    }

    /**
     * Google says "Provincia de Buenos Aires" or "Tierra del Fuego, Antártida e
     * Islas del Atlántico Sur"; posts use the shorter names in `biz.geo.states`.
     */
    private static function province(?string $name): ?string
    {
        if (blank($name)) {
            return null;
        }

        $comparable = fn (string $value): string => Str::lower(Str::ascii($value));
        $wanted = $comparable(Str::after($name, 'Provincia de '));

        foreach (config('biz.geo.states', []) as $state) {
            if ($wanted === $comparable($state) || str_starts_with($wanted, $comparable($state).',')) {
                return $state;
            }
        }

        return null;
    }
}
