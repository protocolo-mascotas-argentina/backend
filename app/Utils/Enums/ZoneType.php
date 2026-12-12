<?php

namespace App\Utils\Enums;

/**
 * Granularity of a canonical zone. The resolver walks a report location from
 * the most specific level down to the province.
 */
enum ZoneType: string
{
    case Neighborhood = 'neighborhood';
    case Locality = 'locality';
    case Municipality = 'municipality';
    case Province = 'province';
    case Country = 'country';

    public function label(): string
    {
        return match ($this) {
            self::Neighborhood => 'Barrio',
            self::Locality => 'Localidad',
            self::Municipality => 'Municipio',
            self::Province => 'Provincia',
            self::Country => 'País',
        };
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
