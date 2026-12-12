<?php

namespace Tests\Feature;

use App\Console\Commands\PruneTrackingData;
use App\Enums\WebSightingStatus;
use App\Models\ExternalPost;
use App\Models\FormSubmission;
use App\Models\PageHit;
use App\Models\WebSighting;
use App\Utils\Enums\ExternalPostStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(PruneTrackingData::class)]
class PruneTrackingDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_deletes_page_hits_past_their_retention_period(): void
    {
        $old = PageHit::query()->create([
            'ip_address' => '203.0.113.7',
            'hit_at' => now()->subMonths(14),
            'identifier' => 'home',
        ]);
        $old->forceFill(['created_at' => now()->subMonths(14)])->save();

        $recent = PageHit::query()->create([
            'ip_address' => '203.0.113.8',
            'hit_at' => now()->subMonths(2),
            'identifier' => 'home',
        ]);

        $this->artisan('app:prune-tracking-data')->assertSuccessful();

        $this->assertDatabaseMissing('page_hits', ['id' => $old->id]);
        $this->assertDatabaseHas('page_hits', ['id' => $recent->id]);
    }

    public function test_it_forgets_the_ip_of_an_old_submission_but_keeps_the_submission(): void
    {
        $submission = FormSubmission::factory()->create([
            'ip_address' => '203.0.113.9',
            'user_agent' => 'Mozilla/5.0',
        ]);
        $submission->forceFill(['created_at' => now()->subMonths(30)])->save();

        $this->artisan('app:prune-tracking-data')->assertSuccessful();

        $submission->refresh();

        $this->assertNull($submission->ip_address);
        $this->assertNull($submission->user_agent);
        $this->assertDatabaseHas('form_submissions', ['id' => $submission->id]);
    }

    public function test_it_keeps_the_ip_of_a_recent_submission(): void
    {
        $submission = FormSubmission::factory()->create([
            'ip_address' => '203.0.113.9',
            'user_agent' => 'Mozilla/5.0',
        ]);

        $this->artisan('app:prune-tracking-data')->assertSuccessful();

        $this->assertSame('203.0.113.9', $submission->refresh()->ip_address);
    }

    public function test_it_deletes_a_scraped_sighting_that_never_matched(): void
    {
        $unmatched = WebSighting::factory()->create(['status' => WebSightingStatus::Pending]);
        $unmatched->forceFill(['created_at' => now()->subDays(120)])->save();

        $confirmed = WebSighting::factory()->create(['status' => WebSightingStatus::Confirmed]);
        $confirmed->forceFill(['created_at' => now()->subDays(120)])->save();

        $this->artisan('app:prune-tracking-data')->assertSuccessful();

        $this->assertDatabaseMissing('web_sightings', ['id' => $unmatched->id]);
        $this->assertDatabaseHas('web_sightings', ['id' => $confirmed->id]);
    }

    public function test_it_keeps_a_recent_scraped_sighting(): void
    {
        $recent = WebSighting::factory()->create(['status' => WebSightingStatus::Pending]);

        $this->artisan('app:prune-tracking-data')->assertSuccessful();

        $this->assertDatabaseHas('web_sightings', ['id' => $recent->id]);
    }

    public function test_it_deletes_an_imported_post_that_never_became_a_case(): void
    {
        $orphan = ExternalPost::factory()->create([
            'pet_id' => null,
            'status' => ExternalPostStatus::Skipped,
        ]);
        $orphan->forceFill(['created_at' => now()->subDays(120)])->save();

        $this->artisan('app:prune-tracking-data')->assertSuccessful();

        $this->assertDatabaseMissing('external_posts', ['id' => $orphan->id]);
    }

    public function test_a_dry_run_counts_without_deleting(): void
    {
        $old = PageHit::query()->create([
            'ip_address' => '203.0.113.7',
            'hit_at' => now()->subMonths(14),
            'identifier' => 'home',
        ]);
        $old->forceFill(['created_at' => now()->subMonths(14)])->save();

        $this->artisan('app:prune-tracking-data', ['--dry-run' => true])->assertSuccessful();

        $this->assertDatabaseHas('page_hits', ['id' => $old->id]);
    }
}
