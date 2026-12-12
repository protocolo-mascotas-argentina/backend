<?php

namespace App\Utils\EXIF;

interface ExifReaderInterface
{
    public function readExifData(string $imagePath): array;
}
