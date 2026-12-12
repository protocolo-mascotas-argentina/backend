<?php

namespace Tests\Unit\Utils\EXIF\GPS;

use App\Utils\EXIF\ExifReaderInterface;
use App\Utils\EXIF\GPS\GPSExtractor;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(GPSExtractor::class)]
class GPSExtractorTest extends TestCase
{
    public function test_get_gps_returns_null_when_no_exif_data()
    {
        $exifReader = $this->createStub(ExifReaderInterface::class);
        $exifReader->method('readExifData')->willReturn([]);

        $gpsExtractor = new GPSExtractor($exifReader);
        $result = $gpsExtractor->getGPS('dummy/images/test.jpg');

        $this->assertNull($result);
    }

    public function test_get_gps_returns_null_when_no_gps_data()
    {
        $exifReader = $this->createStub(ExifReaderInterface::class);
        $exifReader->method('readExifData')->willReturn([]);

        $gpsExtractor = new GPSExtractor($exifReader);
        $result = $gpsExtractor->getGPS('dummy/images/test.jpg');

        $this->assertNull($result);
    }

    public function test_get_gps_returns_correct_coordinates()
    {
        $exifData = [
            'GPS' => [
                'GPSLatitude' => ['34/1', '12/1', '0/1'],
                'GPSLatitudeRef' => 'N',
                'GPSLongitude' => ['118/1', '15/1', '0/1'],
                'GPSLongitudeRef' => 'W',
            ],
        ];

        $exifReader = $this->createStub(ExifReaderInterface::class);
        $exifReader->method('readExifData')->willReturn($exifData);

        $gpsExtractor = new GPSExtractor($exifReader);
        $result = $gpsExtractor->getGPS('dummy/images/test.jpg');

        $this->assertEquals(['latitude' => 34.2, 'longitude' => -118.25], $result);
    }

    public function test_gps2_num_calculations()
    {
        $exifReader = $this->createStub(ExifReaderInterface::class);
        $gpsExtractor = new GPSExtractor($exifReader);

        $reflection = new \ReflectionClass($gpsExtractor);
        $method = $reflection->getMethod('gps2Num');

        $latitude = $method->invokeArgs($gpsExtractor, [['34/1', '12/1', '0/1'], 'N']);
        $longitude = $method->invokeArgs($gpsExtractor, [['118/1', '15/1', '0/1'], 'W']);

        $this->assertEquals(34.2, $latitude);
        $this->assertEquals(-118.25, $longitude);
    }

    public function test_to_float_conversion()
    {
        $exifReader = $this->createStub(ExifReaderInterface::class);
        $gpsExtractor = new GPSExtractor($exifReader);

        $reflection = new \ReflectionClass($gpsExtractor);
        $method = $reflection->getMethod('toFloat');

        $result1 = $method->invokeArgs($gpsExtractor, ['34/1']);
        $result2 = $method->invokeArgs($gpsExtractor, ['12/1']);
        $result3 = $method->invokeArgs($gpsExtractor, ['0/1']);
        $result4 = $method->invokeArgs($gpsExtractor, ['0']);

        $this->assertEquals(34.0, $result1);
        $this->assertEquals(12.0, $result2);
        $this->assertEquals(0.0, $result3);
        $this->assertEquals(0.0, $result4);
    }
}
