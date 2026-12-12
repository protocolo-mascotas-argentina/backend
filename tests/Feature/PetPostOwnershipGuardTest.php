<?php

namespace Tests\Feature;

use App\Policies\PetPostPolicy;
use PHPUnit\Framework\Attributes\CoversNothing;
use Tests\TestCase;

/**
 * Who may act on a lost, found or seen post is answered by {@see PetPostPolicy}
 * through `PetPostAbility`. Comparing a post's `user_id` with a person by hand
 * walks past it, so the day a post has more than one manager that call site
 * would quietly keep locking the family out. Files comparing the `user_id` of
 * something that is not a pet post are listed here with the reason.
 */
#[CoversNothing]
class PetPostOwnershipGuardTest extends TestCase
{
    /**
     * Files allowed to compare a `user_id` with a person, and why.
     *
     * @var array<string, string>
     */
    private const ALLOWED = [
        'app/Policies/PetPostPolicy.php' => 'defines the abilities themselves',
        'app/Actions/RunPhotoLookup.php' => "leaves the searcher's own posts out, mirrored in the SQL corpus query",
        'app/Http/Controllers/API/V1/ExtensionPhotoLookupController.php' => 'a photo lookup',
        'app/Http/Controllers/AppLinkController.php' => 'a phone linked to a staff account',
        'app/Http/Controllers/DeveloperKeysController.php' => 'an exchange partner key',
        'app/Http/Controllers/NewsletterPreferencesController.php' => 'a newsletter subscription',
        'app/Http/Controllers/PhotoLookupController.php' => 'a photo lookup',
        'app/Http/Controllers/PushSubscriptionsController.php' => 'a push delivery recipient',
        'app/Http/Controllers/QuickSearchController.php' => 'a quick search',
        'app/Http/Controllers/ReviewListRecipientController.php' => 'a review list recipient',
        'app/Http/Controllers/Store/CalcoPackageController.php' => 'a calco package',
        'app/Http/Controllers/Store/CalcoPackageFollowupController.php' => 'a calco package',
        'app/Http/Requests/AnswerCalcoPackageFollowupRequest.php' => 'a calco package',
        'app/Models/Message.php' => 'an inbox message author',
        'app/Models/PetCredential.php' => 'a pet credential holder',
        'app/Policies/CommentPolicy.php' => 'a comment author',
        'app/Policies/PhotoLookupPolicy.php' => 'a photo lookup',
        'app/Policies/QuickSearchPolicy.php' => 'a quick search',
        'app/Services/MatchCase/MatchCaseFlow.php' => 'a match case participant',
        'app/Services/Reputation/ReputationCollector.php' => 'credits reputation to whoever published a post and leaves their own votes out, in SQL',
        'app/Services/QuickPost/QuickPostDrafts.php' => 'a quick post draft, before any pet post exists',
        'app/Services/QuickSighting/SighterVerdicts.php' => 'the sighter of a quick sighting, not the seen post',
        'app/Services/QuickSighting/SightingFollowup.php' => 'the sighter of a quick sighting, not the seen post',
        'app/Services/Reunions/ReunionWall.php' => 'a reunion reaction',
        'app/Services/SocialLeads/SocialLeads.php' => "the reporter's own quick search and photo lookup rows",
        'resources/views/matches/partials/_comments.blade.php' => 'a comment author',
        'resources/views/pets/v2/partials/_comments.blade.php' => 'a comment author',
    ];

    /**
     * A `user_id` compared with anything but null, from either side.
     */
    private const PATTERN = '/->user_id\s*+[!=]=++\s*+(?!null\b)|(?<!null)\s[!=]=++\s*+\$[\w>()?-]*->user_id\b/';

    public function test_pet_post_ownership_is_only_checked_through_the_policy(): void
    {
        $offenders = [];

        foreach ([...$this->files(base_path('app')), ...$this->files(resource_path('views'))] as $file) {
            $relative = str_replace(base_path().'/', '', $file);

            if (array_key_exists($relative, self::ALLOWED) || $this->isStaffOnly($relative)) {
                continue;
            }

            if (preg_match(self::PATTERN, (string) file_get_contents($file)) === 1) {
                $offenders[] = $relative;
            }
        }

        $this->assertSame([], $offenders, implode("\n", [
            'These files compare a user_id with a person by hand.',
            'For a pet post use $user->can(PetPostAbility::Manage, $post) or PetPostAbility::Own,',
            'or add the file to PetPostOwnershipGuardTest::ALLOWED with the reason.',
        ]));
    }

    public function test_the_pattern_tells_ownership_checks_from_null_checks(): void
    {
        $this->assertSame(1, preg_match(self::PATTERN, '$post->user_id === $user->id'));
        $this->assertSame(1, preg_match(self::PATTERN, '$user->id !== $post->user_id'));
        $this->assertSame(1, preg_match(self::PATTERN, '(int) $post->user_id == auth()->id()'));
        $this->assertSame(0, preg_match(self::PATTERN, '$post->user_id === null'));
        $this->assertSame(0, preg_match(self::PATTERN, '$post->user_id !== null && $x'));
        $this->assertSame(0, preg_match(self::PATTERN, 'null === $post->user_id'));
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
