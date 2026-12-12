<?php

namespace Tests\Feature;

use App\Console\Commands\Support\FixPostLinks;
use App\Models\Link;
use App\Models\LostPet;
use App\Utils\Enums\LinkPlatform;
use App\Utils\Enums\LinkStatus;
use App\Utils\Enums\LinkVisibility;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(FixPostLinks::class)]
class FixPostLinksCommandTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A row as the old pipeline left it: raw url, no platform, hidden because
     * the old exact-host allowlist did not know about subdomains.
     */
    private function legacyLink(LostPet $lostPet, array $attributes = []): Link
    {
        return Link::factory()->create(array_merge([
            'linkable_type' => LostPet::class,
            'linkable_id' => $lostPet->id,
            'name' => 'facebook_original',
            'url' => 'HTTP://M.Facebook.com/groups/123',
            'platform' => null,
            'status' => LinkStatus::UNVERIFIED,
            'visibility' => LinkVisibility::VISIBILITY_PRIVATE,
        ], $attributes));
    }

    public function test_it_normalizes_classifies_and_publishes_a_legacy_link(): void
    {
        $lostPet = LostPet::factory()->create();
        $link = $this->legacyLink($lostPet);

        $this->artisan('app:fix-post-links', ['pet' => $lostPet->petable_id])
            ->assertSuccessful();

        $link->refresh();

        $this->assertSame('http://m.facebook.com/groups/123', $link->url);
        $this->assertSame(LinkPlatform::FACEBOOK, $link->platform);
        $this->assertSame(LinkStatus::SAFE, $link->status);
        $this->assertTrue($link->isPublished());
    }

    public function test_it_folds_duplicates_of_the_same_destination_and_keeps_their_clicks(): void
    {
        $lostPet = LostPet::factory()->create();

        $keeper = $this->legacyLink($lostPet, ['url' => 'https://facebook.com/groups/123']);
        $keeper->forceFill(['clicks' => 3])->saveQuietly();

        $duplicate = $this->legacyLink($lostPet, ['url' => 'https://FACEBOOK.com/groups/123']);
        $duplicate->forceFill(['clicks' => 4])->saveQuietly();

        $this->artisan('app:fix-post-links', ['pet' => $lostPet->petable_id])
            ->assertSuccessful();

        $this->assertSoftDeleted('links', ['id' => $duplicate->id]);
        $this->assertSame(7, $keeper->fresh()->clicks);
    }

    public function test_an_unreadable_url_is_marked_rejected(): void
    {
        $lostPet = LostPet::factory()->create();
        $link = $this->legacyLink($lostPet, ['url' => 'javascript:alert(1)']);

        $this->artisan('app:fix-post-links', ['pet' => $lostPet->petable_id])
            ->assertSuccessful();

        $this->assertSame(LinkStatus::UNSAFE, $link->fresh()->status);
    }

    public function test_dry_run_reports_without_writing(): void
    {
        $lostPet = LostPet::factory()->create();
        $link = $this->legacyLink($lostPet);

        $this->artisan('app:fix-post-links', ['pet' => $lostPet->petable_id, '--dry-run' => true])
            ->expectsOutputToContain('Simulación')
            ->assertSuccessful();

        $link->refresh();

        $this->assertSame('HTTP://M.Facebook.com/groups/123', $link->url);
        $this->assertNull($link->platform);
        $this->assertSame(LinkStatus::UNVERIFIED, $link->status);
    }

    public function test_a_reviewed_link_keeps_its_verdict_unless_forced(): void
    {
        $lostPet = LostPet::factory()->create();
        $link = $this->legacyLink($lostPet, [
            'url' => 'https://diario-local.example/nota',
            'status' => LinkStatus::SAFE,
            'visibility' => LinkVisibility::VISIBILITY_PUBLIC,
            'reviewed_at' => now(),
        ]);

        $this->artisan('app:fix-post-links', ['pet' => $lostPet->petable_id])->assertSuccessful();

        $this->assertSame(LinkStatus::SAFE, $link->fresh()->status);

        $this->artisan('app:fix-post-links', ['pet' => $lostPet->petable_id, '--force' => true])->assertSuccessful();

        $this->assertSame(LinkStatus::UNVERIFIED, $link->fresh()->status);
    }

    public function test_it_reports_a_case_without_links(): void
    {
        $lostPet = LostPet::factory()->create();

        $this->artisan('app:fix-post-links', ['pet' => $lostPet->petable_id])
            ->expectsOutputToContain('no tiene enlaces externos')
            ->assertSuccessful();
    }

    public function test_it_fails_on_an_unknown_pet(): void
    {
        $this->artisan('app:fix-post-links', ['pet' => 999999])->assertFailed();
    }
}
