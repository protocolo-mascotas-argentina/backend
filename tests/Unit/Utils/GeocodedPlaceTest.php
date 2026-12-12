<?php

namespace Tests\Unit\Utils;

use App\Utils\Geo\GeocodedPlace;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

#[CoversClass(GeocodedPlace::class)]
class GeocodedPlaceTest extends TestCase
{
    /**
     * @param  array<int, array{0: string, 1: string}>  $components  [long_name, type]
     * @return array<string, mixed>
     */
    private function geocoderResult(array $components): array
    {
        return [
            'address_components' => array_map(
                fn (array $component) => (object) ['long_name' => $component[0], 'short_name' => $component[0], 'types' => [$component[1], 'political']],
                $components,
            ),
        ];
    }

    /**
     * @return array<string, array{0: string, 1: string|null}>
     */
    public static function provinces(): array
    {
        return [
            'same name' => ['Neuquén', 'Neuquén'],
            'buenos aires prefix' => ['Provincia de Buenos Aires', 'Buenos Aires'],
            'caba' => ['Ciudad Autónoma de Buenos Aires', 'Ciudad Autónoma de Buenos Aires'],
            'tierra del fuego long name' => ['Tierra del Fuego, Antártida e Islas del Atlántico Sur', 'Tierra del Fuego'],
            'missing accent' => ['Tucuman', 'Tucumán'],
            'outside argentina' => ['Montevideo Department', null],
        ];
    }

    #[DataProvider('provinces')]
    public function test_province_is_named_as_in_the_state_list(string $google, ?string $expected): void
    {
        $place = GeocodedPlace::fromGeocoderResult($this->geocoderResult([[$google, 'administrative_area_level_1']]));

        $this->assertSame($expected, $place->state);
    }

    public function test_city_is_the_locality(): void
    {
        $place = GeocodedPlace::fromGeocoderResult($this->geocoderResult([
            ['Partido de Berazategui', 'administrative_area_level_2'],
            ['Berazategui', 'locality'],
        ]));

        $this->assertSame('Berazategui', $place->city);
    }

    public function test_city_falls_back_to_the_department(): void
    {
        $place = GeocodedPlace::fromGeocoderResult($this->geocoderResult([['Confluencia', 'administrative_area_level_2']]));

        $this->assertSame('Confluencia', $place->city);
    }

    public function test_nothing_known_without_a_result(): void
    {
        $place = GeocodedPlace::fromGeocoderResult(null);

        $this->assertNull($place->city);
        $this->assertNull($place->state);
    }
}
