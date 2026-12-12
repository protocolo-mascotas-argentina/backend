<?php

namespace Tests\Feature;

use App\Services\Media\MediaGate;
use PHPUnit\Framework\Attributes\CoversNothing;
use Tests\TestCase;

/**
 * Photo visibility is only as good as the narrowest way to read a photo. Reading
 * a pet's media collection directly walks past {@see MediaGate},
 * so call site number thirty-one cannot quietly leak a family photo: it has to
 * come here and say why.
 */
#[CoversNothing]
class MediaVisibilityGuardTest extends TestCase
{
    /**
     * Files allowed to read the photos collection unfiltered, and why.
     *
     * @var array<string, string>
     */
    private const ALLOWED = [
        'app/Traits/HasClassifiedMedia.php' => 'defines the gated accessors themselves',
        'app/Models/QuickSightseeing.php' => 'quick sightings are not classified yet',
        'app/Services/HuellarService.php' => 'reads the quick sighting collection, not a pet post',
    ];

    public function test_pet_photos_are_only_read_through_the_gated_accessors(): void
    {
        $offenders = [];

        foreach ($this->phpFiles(base_path('app')) as $file) {
            $relative = str_replace(base_path().'/', '', $file);

            if (array_key_exists($relative, self::ALLOWED)) {
                continue;
            }

            $contents = (string) file_get_contents($file);

            if (str_contains($contents, "getMedia('photos')") || str_contains($contents, "getFirstMedia('photos')")) {
                $offenders[] = $relative;
            }
        }

        $this->assertSame([], $offenders, implode("\n", [
            'These files read pet photos without passing through MediaGate.',
            'Use publicPhotos(), visiblePhotos($viewer) or allPhotos() from HasClassifiedMedia,',
            'or add the file to MediaVisibilityGuardTest::ALLOWED with the reason.',
        ]));
    }

    /**
     * @return array<int, string>
     */
    private function phpFiles(string $directory): array
    {
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($directory));
        $files = [];

        foreach ($iterator as $file) {
            if ($file->isFile() && $file->getExtension() === 'php') {
                $files[] = $file->getPathname();
            }
        }

        return $files;
    }
}
