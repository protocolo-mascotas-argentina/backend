<?php

namespace Tests\Feature;

use App\Models\PetFeature;
use PHPUnit\Framework\Attributes\CoversNothing;
use Tests\TestCase;

/**
 * Señas particulares are how a family checks that whoever has their pet really
 * has it, so they are team-only even when they show on a public photo. Any file
 * that reads {@see PetFeature} rows can leak them to a listing, the public
 * quick search, MEIDAM, the MCP or a PDF; a new reader has to be listed here
 * with the reason. There is deliberately no blanket exemption for admin paths.
 */
#[CoversNothing]
class PetFeaturePrivacyGuardTest extends TestCase
{
    /**
     * @var array<string, string>
     */
    private const ALLOWED = [
        'app/Models/Pet.php' => 'declares the relation',
        'app/Models/PetFeature.php' => 'the model itself',
        'app/Actions/ExtractPetFeatures.php' => 'writes the AI rows',
        'app/Services/PetFeatures/PetFeatureEmbedder.php' => 'embeds rows',
        'app/Services/PetFeatures/PetFeatureInputs.php' => 'hides rows whose photo is no longer public',
        'app/Services/PetFeatures/PetFeatureSearch.php' => 'the staff-only ranker',
        'app/Services/PetFeatures/PetFeatureQueries.php' => 'seeds a staff search with a pet\'s own features',
        'app/Services/PetFeatures/PetFeatureResultRows.php' => 'prints staff search results',
        'app/Http/Controllers/Admin/PetFeaturesController.php' => 'staff page, view private pet details',
        'app/Http/Controllers/Admin/PetFeatureSettingsController.php' => 'staff counts, permission:system',
        'app/Http/Controllers/Admin/AdminPetsController.php' => 'read-only block on the admin pet page, view private pet details',
        'resources/views/admin/pets/edit.blade.php' => 'that read-only block',
    ];

    public function test_pet_features_are_only_read_by_listed_staff_files(): void
    {
        $offenders = [];

        foreach ([...$this->files(base_path('app')), ...$this->files(resource_path('views')), ...$this->files(base_path('routes'))] as $file) {
            $relative = str_replace(base_path().'/', '', $file);

            if (array_key_exists($relative, self::ALLOWED)) {
                continue;
            }

            if (preg_match('/\bPetFeature\b|identifyingMarks|table\(\s*[\'"]pet_features[\'"]/', (string) file_get_contents($file)) === 1) {
                $offenders[] = $relative;
            }
        }

        $this->assertSame([], $offenders, implode("\n", [
            'These files read señas particulares (PetFeature) without being on the team-only list.',
            'They must never reach a public page, the public quick search, MEIDAM, the MCP or a PDF.',
            'If the file is staff-only, add it to PetFeaturePrivacyGuardTest::ALLOWED with the reason.',
        ]));
    }

    /**
     * @return array<int, string>
     */
    private function files(string $directory): array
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
