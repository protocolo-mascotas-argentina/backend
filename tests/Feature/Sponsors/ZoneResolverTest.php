<?php

namespace Tests\Feature\Sponsors;

use App\Models\Location;
use App\Models\Zone;
use App\Services\Sponsors\ZoneResolver;
use App\Utils\Enums\ZoneType;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(ZoneResolver::class)]
#[CoversClass(Zone::class)]
class ZoneResolverTest extends TestCase
{
    use DatabaseTransactions;

    private function resolver(): ZoneResolver
    {
        return app(ZoneResolver::class);
    }

    public function test_it_prefers_the_most_specific_existing_zone(): void
    {
        Zone::factory()->named('Berazategui')->ofType(ZoneType::Municipality)->create();
        $neighbourhood = Zone::factory()->named('El Pato')->ofType(ZoneType::Neighborhood)->create();

        $location = Location::factory()->make([
            'zone' => 'El Pato',
            'city' => 'Berazategui',
            'state' => 'Buenos Aires',
        ]);

        $this->assertSame($neighbourhood->id, $this->resolver()->resolveForLocation($location)?->id);
    }

    public function test_it_falls_back_to_the_city_when_the_neighbourhood_has_no_zone(): void
    {
        $city = Zone::factory()->named('Berazategui')->ofType(ZoneType::Municipality)->create();

        $location = Location::factory()->make([
            'zone' => 'El Pato',
            'city' => 'Berazategui',
            'state' => 'Buenos Aires',
        ]);

        $this->assertSame($city->id, $this->resolver()->resolveForLocation($location)?->id);
    }

    public function test_matching_ignores_case_and_accents(): void
    {
        $zone = Zone::factory()->named('Córdoba')->ofType(ZoneType::Municipality)->create();

        $location = Location::factory()->make([
            'zone' => null,
            'city' => 'CORDOBA',
            'state' => 'Córdoba',
        ]);

        $this->assertSame($zone->id, $this->resolver()->resolveForLocation($location)?->id);
    }

    public function test_an_inactive_zone_never_resolves(): void
    {
        Zone::factory()->named('Quilmes')->inactive()->create();

        $location = Location::factory()->make(['zone' => null, 'city' => 'Quilmes', 'state' => 'Buenos Aires']);

        $this->assertNull($this->resolver()->resolveForLocation($location));
    }

    public function test_a_location_without_a_canonical_zone_resolves_to_nothing(): void
    {
        $location = Location::factory()->make(['zone' => 'Villa X', 'city' => 'Ciudad Y', 'state' => 'Provincia Z']);

        $this->assertNull($this->resolver()->resolveForLocation($location));
        $this->assertNull($this->resolver()->resolveForLocation(null));
    }
}
