<?php

namespace Tests\Unit;

use App\Services\Process\Geo\BoundingBox;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(BoundingBox::class)]
class BoundingBoxTest extends TestCase
{
    public function test_latitude_delta_is_the_radius_in_degrees(): void
    {
        $box = BoundingBox::around(-34.60, -58.38, 111.0);

        $this->assertEqualsWithDelta(1.0, $box->latitudeDelta, 0.0001);
    }

    public function test_longitude_delta_widens_away_from_the_equator(): void
    {
        $atEquator = BoundingBox::around(0.0, -58.38, 60.0);
        $atBuenosAires = BoundingBox::around(-34.60, -58.38, 60.0);

        $this->assertGreaterThan($atEquator->longitudeDelta, $atBuenosAires->longitudeDelta);
    }

    public function test_longitude_delta_covers_the_globe_at_the_pole(): void
    {
        $box = BoundingBox::around(90.0, 0.0, 60.0);

        $this->assertSame(180.0, $box->longitudeDelta);
    }

    public function test_box_contains_every_point_within_the_radius(): void
    {
        $latitude = -34.60;
        $longitude = -58.38;
        $radiusKm = 60.0;

        $box = BoundingBox::around($latitude, $longitude, $radiusKm);

        // Walk the circle and assert no point on it falls outside the box.
        for ($bearing = 0; $bearing < 360; $bearing += 15) {
            $radians = deg2rad($bearing);
            $pointLatitude = $latitude + ($radiusKm / 111.0) * cos($radians);
            $pointLongitude = $longitude + ($radiusKm / (111.0 * cos(deg2rad($latitude)))) * sin($radians);

            $this->assertLessThanOrEqual(
                $box->latitudeDelta + 1e-9,
                abs($pointLatitude - $latitude),
                "latitude escaped the box at bearing {$bearing}"
            );
            $this->assertLessThanOrEqual(
                $box->longitudeDelta + 1e-9,
                abs($pointLongitude - $longitude),
                "longitude escaped the box at bearing {$bearing}"
            );
        }
    }
}
