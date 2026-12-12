<?php

namespace Tests\Feature;

use App\Console\Commands\CheckLinksValidity;
use App\Models\Link;
use App\Utils\Enums\LinkStatus;
use App\Utils\Enums\LinkVisibility;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(CheckLinksValidity::class)]
class CheckLinksValidityCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_publishes_an_unreviewed_link_the_allowlist_now_accepts(): void
    {
        $link = Link::factory()->create([
            'url' => 'https://www.facebook.com/groups/123',
            'status' => LinkStatus::UNVERIFIED,
            'visibility' => LinkVisibility::VISIBILITY_PRIVATE,
        ]);

        $this->artisan(CheckLinksValidity::class)->assertSuccessful();

        $link->refresh();
        $this->assertSame(LinkStatus::SAFE, $link->status);
        $this->assertSame(LinkVisibility::VISIBILITY_PUBLIC, $link->visibility);
    }

    public function test_it_leaves_a_link_a_moderator_reviewed_alone(): void
    {
        $link = Link::factory()->create([
            'url' => 'https://www.facebook.com/groups/123',
            'status' => LinkStatus::UNVERIFIED,
            'visibility' => LinkVisibility::VISIBILITY_PRIVATE,
            'reviewed_at' => now(),
        ]);

        $this->artisan(CheckLinksValidity::class)->assertSuccessful();

        $this->assertSame(LinkStatus::UNVERIFIED, $link->fresh()->status);
    }

    public function test_all_option_re_evaluates_reviewed_links_too(): void
    {
        $link = Link::factory()->create([
            'url' => 'https://www.facebook.com/groups/123',
            'status' => LinkStatus::UNVERIFIED,
            'visibility' => LinkVisibility::VISIBILITY_PRIVATE,
            'reviewed_at' => now(),
        ]);

        $this->artisan(CheckLinksValidity::class, ['--all' => true])->assertSuccessful();

        $this->assertSame(LinkStatus::SAFE, $link->fresh()->status);
    }

    public function test_it_runs_nightly_instead_of_every_few_minutes(): void
    {
        $event = collect($this->app->make(Schedule::class)->events())
            ->first(fn (Event $event) => str_contains((string) $event->command, 'app:check-links-validity'));

        $this->assertNotNull($event);
        $this->assertSame('10 4 * * *', $event->expression);
    }

    public function test_the_review_queue_is_indexed(): void
    {
        $columns = collect(Schema::getIndexes('links'))
            ->firstWhere('name', 'links_review_queue_index')['columns'] ?? null;

        $this->assertSame(['reviewed_at', 'deleted_at', 'status', 'id'], $columns);
    }
}
