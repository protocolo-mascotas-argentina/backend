<?php

namespace Tests\Unit\Models;

use App\Models\Location;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(Location::class)]
class LocationAddressTest extends TestCase
{
    private function location(array $overrides = []): Location
    {
        return new Location(array_merge([
            'street' => 'Av Cabildo',
            'number' => '1200',
            'floor' => '3',
            'apt' => 'B',
            'zone' => 'Belgrano',
            'city' => 'CABA',
            'state' => 'Ciudad Autónoma de Buenos Aires',
            'postal_code' => 'C1426',
        ], $overrides));
    }

    public function test_street_num_joins_street_and_number(): void
    {
        $this->assertSame('Av Cabildo 1200', $this->location()->street_num);
    }

    public function test_full_address_includes_floor_and_apartment(): void
    {
        $this->assertSame('Av Cabildo 1200 3 B', $this->location()->full_address);
    }

    public function test_geocoder_address_uses_the_street_when_present(): void
    {
        $this->assertSame(
            'Av Cabildo 1200, C1426 Belgrano, CABA, Argentina',
            $this->location()->geocoder_address
        );
    }

    public function test_geocoder_address_falls_back_to_the_zone_without_a_street(): void
    {
        $location = $this->location(['street' => null]);

        $this->assertSame('Belgrano, CABA, Argentina', $location->geocoder_address);
    }

    public function test_friendly_address_leads_with_the_full_address(): void
    {
        $this->assertSame(
            'Av Cabildo 1200 3 B, Belgrano (C1426), Ciudad Autónoma de Buenos Aires',
            $this->location()->friendly_address
        );
    }

    public function test_friendly_area_omits_an_empty_postal_code(): void
    {
        $location = $this->location(['postal_code' => null]);

        $this->assertSame(
            'Belgrano, CABA, Ciudad Autónoma de Buenos Aires',
            $location->friendly_area
        );
    }

    public function test_friendly_address_leaves_out_missing_parts(): void
    {
        $location = $this->location([
            'street' => null,
            'number' => null,
            'floor' => null,
            'apt' => null,
            'postal_code' => null,
            'state' => '',
            'zone' => 'Catriel y Elordi, Neuquén',
        ]);

        $this->assertSame('Catriel y Elordi, Neuquén', $location->friendly_address);
    }

    public function test_friendly_address_without_a_street_starts_at_the_zone(): void
    {
        $location = $this->location(['street' => null, 'number' => null, 'floor' => null, 'apt' => null]);

        $this->assertSame('Belgrano (C1426), Ciudad Autónoma de Buenos Aires', $location->friendly_address);
    }
}
