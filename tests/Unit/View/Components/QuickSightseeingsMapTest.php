<?php

namespace Tests\Unit\View\Components;

use App\Models\QuickSightseeing;
use App\View\Components\QuickSightseeingsMap;
use Illuminate\Database\Eloquent\Collection;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(QuickSightseeingsMap::class)]
class QuickSightseeingsMapTest extends TestCase
{
    public function test_component_filters_sightings_without_gps(): void
    {
        $sightings = new Collection([
            new QuickSightseeing([
                'id' => 1,
                'gps_latitude' => -34.5889,
                'gps_longitude' => -58.4159,
                'seen_at' => now(),
                'description' => 'Test 1',
            ]),
            new QuickSightseeing([
                'id' => 2,
                'gps_latitude' => null,
                'gps_longitude' => null,
                'seen_at' => now(),
                'description' => 'Test 2 - no GPS',
            ]),
            new QuickSightseeing([
                'id' => 3,
                'gps_latitude' => -34.5833,
                'gps_longitude' => -58.4200,
                'seen_at' => now(),
                'description' => 'Test 3',
            ]),
        ]);

        $component = new QuickSightseeingsMap($sightings);

        $this->assertCount(2, $component->markers);
        $this->assertEquals(-34.5889, $component->markers[0]['lat']);
        $this->assertEquals(-58.4159, $component->markers[0]['lng']);
    }

    public function test_component_calculates_center_for_single_marker(): void
    {
        $sightings = new Collection([
            new QuickSightseeing([
                'gps_latitude' => -34.5889,
                'gps_longitude' => -58.4159,
                'seen_at' => now(),
            ]),
        ]);

        $component = new QuickSightseeingsMap($sightings);

        $this->assertEquals(-34.5889, $component->center['lat']);
        $this->assertEquals(-58.4159, $component->center['lng']);
    }

    public function test_component_calculates_center_for_multiple_markers(): void
    {
        $sightings = new Collection([
            new QuickSightseeing([
                'gps_latitude' => -34.5889,
                'gps_longitude' => -58.4159,
                'seen_at' => now(),
            ]),
            new QuickSightseeing([
                'gps_latitude' => -34.5833,
                'gps_longitude' => -58.4200,
                'seen_at' => now(),
            ]),
        ]);

        $component = new QuickSightseeingsMap($sightings);

        // Average of -34.5889 and -34.5833 = -34.5861
        $this->assertEqualsWithDelta(-34.5861, $component->center['lat'], 0.0001);
        // Average of -58.4159 and -58.4200 = -58.41795
        $this->assertEqualsWithDelta(-58.41795, $component->center['lng'], 0.00001);
    }

    public function test_component_returns_null_center_when_no_gps_data(): void
    {
        $sightings = new Collection([
            new QuickSightseeing([
                'gps_latitude' => null,
                'gps_longitude' => null,
                'seen_at' => now(),
            ]),
        ]);

        $component = new QuickSightseeingsMap($sightings);

        $this->assertNull($component->center);
        $this->assertEmpty($component->markers);
    }

    public function test_marker_includes_formatted_data(): void
    {
        $date = now();
        $sightings = new Collection([
            new QuickSightseeing([
                'gps_latitude' => -34.5889,
                'gps_longitude' => -58.4159,
                'gps_accuracy' => 10.5,
                'seen_at' => $date,
                'description' => 'Test description',
                'manual_location' => 'Test location',
            ]),
        ]);

        $component = new QuickSightseeingsMap($sightings);

        $marker = $component->markers[0];
        $this->assertEquals('Test description', $marker['description']);
        $this->assertEquals('Test location', $marker['location']);
        $this->assertEquals(10.5, $marker['accuracy']);
        $this->assertEquals($date->format('d/m/Y H:i'), $marker['title']);
    }
}
