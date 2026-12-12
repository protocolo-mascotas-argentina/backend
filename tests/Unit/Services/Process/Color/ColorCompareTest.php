<?php

namespace Tests\Unit\Services\Process\Color;

use App\Services\Process\Color\ColorCompare;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(ColorCompare::class)]
class ColorCompareTest extends TestCase
{
    public function test_it_calculates_distance_between_colors(): void
    {
        $colorCompare = resolve(ColorCompare::class);

        $diff = $colorCompare->colorDistance('#b5651d', '#654321');

        $this->assertEqualsWithDelta(35.57042779877565, $diff, 0.0000001);
    }

    public function test_it_calculates_distance_between_same_colors(): void
    {
        $colorCompare = resolve(ColorCompare::class);

        $diff = $colorCompare->colorDistance('#b5651d', '#b5651d');

        $this->assertEquals(0.0, $diff);
    }
}
