<?php

namespace Tests\Feature;

use App\Traits\HasPrivateAccessories;
use PHPUnit\Framework\Attributes\CoversNothing;
use Tests\TestCase;

/**
 * On lost and found posts the collar's colour and description, the chapita text
 * and the accessory tags are how a family proves the pet is theirs. Reading the
 * columns or the tag list directly walks past {@see HasPrivateAccessories}, so a
 * new call site cannot quietly print them on a listing: it has to come here and
 * say why.
 */
#[CoversNothing]
class AccessoryPrivacyGuardTest extends TestCase
{
    /**
     * Files allowed to read the accessory columns directly, and why.
     *
     * @var array<string, string>
     */
    private const ALLOWED_COLUMNS = [
        'app/Traits/HasPrivateAccessories.php' => 'defines the gated accessors themselves',
        'app/Services/Process/PetCompare/PetCompare.php' => 'scores matches internally, never displays them',
        'app/Services/QuickSearch/QuickSearchRanker.php' => 'scores the colour; names it only for sightings',
        'app/Services/HuellarPetPatchService.php' => 'fills empty columns from Huellar data',
        'app/Services/Credential/CredentialPrefillService.php' => "prefills the owner's own credential",
        'app/Services/QuickPost/PostCompletion.php' => 'the completion checklist, behind PetPostAbility::Manage, checks and writes them',
        'resources/views/forms/partials/_accessories.blade.php' => 'the form fields that write them',
    ];

    /**
     * Files allowed to read a pet's whole tag list, and why.
     *
     * @var array<string, string>
     */
    private const ALLOWED_TAGS = [
        'app/Traits/HasPrivateAccessories.php' => 'defines the gated accessors themselves',
        'app/Services/Process/PetCompare/PetCompare.php' => 'scores matches internally, never displays them',
        'app/Http/Controllers/PetController.php' => 'the tag editor saves the whole list, staff only',
        'resources/views/sightseeings/show.blade.php' => 'the sighting side, which is public by design',
    ];

    public function test_accessory_columns_are_only_read_through_the_gated_accessors(): void
    {
        $offenders = $this->offenders('/->(collar_color|collar_description|idtag_description)\b/', self::ALLOWED_COLUMNS);

        $this->assertSame([], $offenders, implode("\n", [
            'These files read collar or chapita details without passing through HasPrivateAccessories.',
            'Use visibleCollarDescription($viewer), publicCollarDescription() and friends,',
            'or add the file to AccessoryPrivacyGuardTest::ALLOWED_COLUMNS with the reason.',
        ]));
    }

    public function test_pet_tags_are_only_read_through_the_gated_accessors(): void
    {
        $offenders = $this->offenders('/->tags(->|\s+as\b)/', self::ALLOWED_TAGS);

        $this->assertSame([], $offenders, implode("\n", [
            'These files read pet tags without passing through HasPrivateAccessories.',
            'Use visibleTags($viewer), visibleTagNames($viewer) or publicTagNames(),',
            'or add the file to AccessoryPrivacyGuardTest::ALLOWED_TAGS with the reason.',
        ]));
    }

    /**
     * @param  array<string, string>  $allowed
     * @return array<int, string>
     */
    private function offenders(string $pattern, array $allowed): array
    {
        $offenders = [];

        foreach ([...$this->files(base_path('app')), ...$this->files(resource_path('views'))] as $file) {
            $relative = str_replace(base_path().'/', '', $file);

            if (array_key_exists($relative, $allowed) || $this->isStaffOnly($relative)) {
                continue;
            }

            if (preg_match($pattern, (string) file_get_contents($file)) === 1) {
                $offenders[] = $relative;
            }
        }

        return $offenders;
    }

    private function isStaffOnly(string $relative): bool
    {
        return str_starts_with($relative, 'app/Http/Controllers/Admin/')
            || str_starts_with($relative, 'resources/views/admin/');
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
