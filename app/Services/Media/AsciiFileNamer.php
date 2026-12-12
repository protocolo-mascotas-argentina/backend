<?php

namespace App\Services\Media;

use Illuminate\Support\Str;
use Spatie\MediaLibrary\Support\FileNamer\DefaultFileNamer;

/**
 * Media file names folded to plain ASCII.
 *
 * People name photos the way they speak — `Ñoño en la plaza.jpg` — and Media
 * Library's own sanitiser only strips control characters, so the accent ends up
 * in the path on disk. Intervention reads a path holding any non-ASCII byte as
 * if it were the image's own bytes and fails to decode a perfectly good photo,
 * which took posters, watermarks and comparison previews down with it. The
 * image side is fixed at every call site; this keeps the paths themselves plain
 * so the next library with the same habit has nothing to trip on.
 *
 * A name that is nothing but accents or emoji folds away to nothing, so it
 * falls back to a stable digest of what the person actually typed.
 */
class AsciiFileNamer extends DefaultFileNamer
{
    public function originalFileName(string $fileName): string
    {
        $baseName = parent::originalFileName($fileName);

        $ascii = preg_replace('/[^ -~]/', '', Str::ascii($baseName)) ?? '';
        $ascii = trim($ascii, '-. ');

        return $ascii !== '' ? $ascii : 'foto-'.substr(md5($baseName), 0, 12);
    }
}
