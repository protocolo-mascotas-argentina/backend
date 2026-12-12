<?php

namespace Tests\Unit\Actions;

use App\Actions\ResolveSightingCoordinates;
use App\Utils\EXIF\ExifReaderInterface;
use App\Utils\EXIF\GPS\GPSExtractor;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(ResolveSightingCoordinates::class)]
class ResolveSightingCoordinatesTest extends TestCase
{
    private function resolver(array $exif = []): ResolveSightingCoordinates
    {
        $reader = new class($exif) implements ExifReaderInterface
        {
            public function __construct(private array $exif) {}

            public function readExifData(string $imagePath): array
            {
                return $this->exif;
            }
        };

        return new ResolveSightingCoordinates(new GPSExtractor($reader));
    }

    public function test_coordinates_read_by_the_browser_are_used(): void
    {
        $coordinates = $this->resolver()->execute('-34.6037', '-58.3816', '/tmp/photo.jpg');

        $this->assertSame(
            ['latitude' => -34.6037, 'longitude' => -58.3816, 'source' => 'browser'],
            $coordinates
        );
    }

    public function test_an_untouched_photo_still_falls_back_to_its_exif(): void
    {
        $resolver = $this->resolver([
            'GPS' => [
                'GPSLatitude' => ['34/1', '36/1', '13/1'],
                'GPSLatitudeRef' => 'S',
                'GPSLongitude' => ['58/1', '22/1', '53/1'],
                'GPSLongitudeRef' => 'W',
            ],
        ]);

        $coordinates = $resolver->execute(null, null, '/tmp/photo.jpg');

        $this->assertSame('exif', $coordinates['source']);
        $this->assertEqualsWithDelta(-34.6036, $coordinates['latitude'], 0.001);
        $this->assertEqualsWithDelta(-58.3814, $coordinates['longitude'], 0.001);
    }

    public function test_a_photo_without_coordinates_resolves_to_nothing(): void
    {
        $this->assertNull($this->resolver()->execute(null, null, '/tmp/photo.jpg'));
        $this->assertNull($this->resolver()->execute('', '', null));
    }
}
