<?php

namespace App\Utils\EXIF;

class ExifReader implements ExifReaderInterface
{
    public function readExifData(string $imagePath): array
    {
        return @exif_read_data($imagePath, 'EXIF', true) ?: [];
    }
}
