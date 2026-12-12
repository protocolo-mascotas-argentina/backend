<?php

namespace Tests\Feature;

use App\Console\Commands\Support\FindOrphanUploadedMedia;
use App\Models\FormSubmission;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(FindOrphanUploadedMedia::class)]
class FindOrphanUploadedMediaCommandTest extends TestCase
{
    use DatabaseTransactions;

    public function test_command_lists_directories_without_matching_form_submission_event_id(): void
    {
        Storage::fake('public');

        $existingEventId = '20260414-LD-12345678901234567890';
        $orphanEventId = '20260414-LD-09876543210987654321';

        FormSubmission::factory()->create([
            'event_id' => $existingEventId,
        ]);

        Storage::disk('public')->makeDirectory("uploads/{$existingEventId}");
        Storage::disk('public')->makeDirectory("uploads/{$orphanEventId}");

        $this->artisan('app:find-orphan-uploaded-media')
            ->expectsOutput('Found 1 orphan upload directory:')
            ->expectsOutput("uploads/{$orphanEventId}")
            ->assertExitCode(0);
    }

    public function test_command_reports_when_no_orphans_are_found(): void
    {
        Storage::fake('public');

        $eventId = '20260414-LD-12345678901234567890';

        FormSubmission::factory()->create([
            'event_id' => $eventId,
        ]);

        Storage::disk('public')->makeDirectory("uploads/{$eventId}");

        $this->artisan('app:find-orphan-uploaded-media')
            ->expectsOutput('No orphan upload directories found.')
            ->assertExitCode(0);
    }

    public function test_command_can_delete_orphan_directories_with_delete_option(): void
    {
        Storage::fake('public');

        $existingEventId = '20260414-LD-12345678901234567890';
        $orphanEventId = '20260414-LD-09876543210987654321';

        FormSubmission::factory()->create([
            'event_id' => $existingEventId,
        ]);

        Storage::disk('public')->makeDirectory("uploads/{$existingEventId}");
        Storage::disk('public')->makeDirectory("uploads/{$orphanEventId}");

        $this->artisan('app:find-orphan-uploaded-media', ['--delete' => true])
            ->expectsConfirmation('Delete orphan directories?', 'yes')
            ->expectsOutput("Deleted uploads/{$orphanEventId}")
            ->expectsOutput('Orphan directories deleted.')
            ->assertExitCode(0);

        $this->assertFalse(Storage::disk('public')->exists("uploads/{$orphanEventId}"));
        $this->assertTrue(Storage::disk('public')->exists("uploads/{$existingEventId}"));
    }
}
