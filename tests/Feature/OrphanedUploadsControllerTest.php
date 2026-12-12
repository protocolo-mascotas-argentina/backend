<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\OrphanedUploadsController;
use App\Models\FormSubmission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

#[CoversClass(OrphanedUploadsController::class)]
class OrphanedUploadsControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function rootUser(): User
    {
        $role = Role::firstOrCreate(['name' => 'root']);
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->assignRole($role);

        return $user;
    }

    private function nonRootUser(): User
    {
        $role = Role::firstOrCreate(['name' => 'admin']);
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->assignRole($role);

        return $user;
    }

    private function stageDir(string $eventId, int $files = 1, int $ageHours = 48): void
    {
        for ($i = 1; $i <= $files; $i++) {
            Storage::disk('public')->put('uploads/'.$eventId.'/photo_'.str_pad((string) $i, 32, 'a', STR_PAD_LEFT).'.jpg', 'x');
        }
        // move last-modified into the past
        $dir = Storage::disk('public')->path('uploads/'.$eventId);
        foreach (scandir($dir) as $f) {
            if ($f === '.' || $f === '..') {
                continue;
            }
            touch($dir.'/'.$f, now()->subHours($ageHours)->getTimestamp());
        }
        touch($dir, now()->subHours($ageHours)->getTimestamp());
    }

    public function test_guest_cannot_access_index(): void
    {
        $this->get(route('admin.orphaned-uploads.index'))->assertRedirect(route('login'));
    }

    public function test_non_root_cannot_access_index(): void
    {
        $this->actingAs($this->nonRootUser())
            ->get(route('admin.orphaned-uploads.index'))
            ->assertForbidden();
    }

    public function test_root_sees_orphan_dirs_but_not_dirs_with_submission(): void
    {
        $orphan = '20260101-LD-abcdefghijklmnopqrst';
        $linked = '20260102-LD-zzzzzzzzzzzzzzzzzzzz';

        $this->stageDir($orphan, files: 2, ageHours: 48);
        $this->stageDir($linked, files: 1, ageHours: 48);

        FormSubmission::factory()->create(['event_id' => $linked, 'type' => 'LD']);

        $response = $this->actingAs($this->rootUser())
            ->get(route('admin.orphaned-uploads.index'));

        $response->assertOk();
        $response->assertSee($orphan);
        $response->assertDontSee($linked);
    }

    public function test_min_age_filter_hides_recent_uploads(): void
    {
        $recent = '20260101-LD-recent00000000000000';
        $old = '20260101-LD-old00000000000000000';

        $this->stageDir($recent, ageHours: 1);
        $this->stageDir($old, ageHours: 48);

        $response = $this->actingAs($this->rootUser())
            ->get(route('admin.orphaned-uploads.index', ['min_age_hours' => 24]));

        $response->assertOk();
        $response->assertSee($old);
        $response->assertDontSee($recent);
    }

    public function test_show_returns_file_list_for_orphan(): void
    {
        $eventId = '20260101-LD-showtest000000000000';
        $this->stageDir($eventId, files: 2, ageHours: 48);

        $this->actingAs($this->rootUser())
            ->get(route('admin.orphaned-uploads.show', $eventId))
            ->assertOk()
            ->assertSee($eventId);
    }

    public function test_show_rejects_event_with_form_submission(): void
    {
        $eventId = '20260101-LD-linkedshow0000000000';
        $this->stageDir($eventId, ageHours: 48);
        FormSubmission::factory()->create(['event_id' => $eventId, 'type' => 'LD']);

        $this->actingAs($this->rootUser())
            ->get(route('admin.orphaned-uploads.show', $eventId))
            ->assertNotFound();
    }

    public function test_destroy_removes_orphan_directory(): void
    {
        $eventId = '20260101-LD-deletetest0000000000';
        $this->stageDir($eventId, files: 2, ageHours: 48);

        $this->actingAs($this->rootUser())
            ->delete(route('admin.orphaned-uploads.destroy', $eventId))
            ->assertRedirect(route('admin.orphaned-uploads.index'));

        $this->assertFalse(Storage::disk('public')->exists('uploads/'.$eventId));
    }

    public function test_destroy_refuses_when_form_submission_exists(): void
    {
        $eventId = '20260101-LD-linkeddelete00000000';
        $this->stageDir($eventId, ageHours: 48);
        FormSubmission::factory()->create(['event_id' => $eventId, 'type' => 'LD']);

        $this->actingAs($this->rootUser())
            ->delete(route('admin.orphaned-uploads.destroy', $eventId))
            ->assertForbidden();

        $this->assertTrue(Storage::disk('public')->exists('uploads/'.$eventId));
    }

    public function test_bulk_destroy_deletes_matching_orphans(): void
    {
        $a = '20260101-LD-bulka0000000000000aa';
        $b = '20260101-LD-bulkb0000000000000bb';
        $this->stageDir($a, ageHours: 48);
        $this->stageDir($b, ageHours: 48);

        $this->actingAs($this->rootUser())
            ->delete(route('admin.orphaned-uploads.bulk-destroy'), ['min_age_hours' => 24])
            ->assertRedirect();

        $this->assertFalse(Storage::disk('public')->exists('uploads/'.$a));
        $this->assertFalse(Storage::disk('public')->exists('uploads/'.$b));
    }

    public function test_bulk_destroy_deletes_only_selected_event_ids(): void
    {
        $a = '20260101-LD-bulksela00000000000a';
        $b = '20260101-LD-bulkselb00000000000b';
        $c = '20260101-LD-bulkselc00000000000c';
        $this->stageDir($a, ageHours: 48);
        $this->stageDir($b, ageHours: 48);
        $this->stageDir($c, ageHours: 48);

        $this->actingAs($this->rootUser())
            ->delete(route('admin.orphaned-uploads.bulk-destroy'), [
                'min_age_hours' => 24,
                'event_ids' => [$a, $c],
            ])
            ->assertRedirect();

        $this->assertFalse(Storage::disk('public')->exists('uploads/'.$a));
        $this->assertTrue(Storage::disk('public')->exists('uploads/'.$b));
        $this->assertFalse(Storage::disk('public')->exists('uploads/'.$c));
    }

    public function test_bulk_destroy_skips_selected_with_form_submission(): void
    {
        $a = '20260101-LD-bulkskipa0000000000';
        $this->stageDir($a, ageHours: 48);
        FormSubmission::factory()->create(['event_id' => $a, 'type' => 'LD']);

        $this->actingAs($this->rootUser())
            ->delete(route('admin.orphaned-uploads.bulk-destroy'), [
                'min_age_hours' => 24,
                'event_ids' => [$a],
            ])
            ->assertRedirect();

        $this->assertTrue(Storage::disk('public')->exists('uploads/'.$a));
    }

    public function test_bulk_destroy_accepts_low_min_age_hours(): void
    {
        $a = '20260101-LD-bulklow00000000000aa';
        $this->stageDir($a, ageHours: 2);

        $this->actingAs($this->rootUser())
            ->delete(route('admin.orphaned-uploads.bulk-destroy'), ['min_age_hours' => 1])
            ->assertRedirect();

        $this->assertFalse(Storage::disk('public')->exists('uploads/'.$a));
    }

    public function test_the_index_reports_human_readable_totals(): void
    {
        $this->stageDir('20250101-LD-'.str_repeat('a', 20), files: 2);

        $response = $this->actingAs($this->rootUser())
            ->get(route('admin.orphaned-uploads.index'));

        $response->assertOk();
        $totals = $response->viewData('totals');

        $this->assertSame(1, $totals['count']);
        $this->assertSame(2, $totals['files']);
        $this->assertStringContainsString('KB', $totals['size']);
    }

    public function test_each_row_carries_its_own_formatted_size(): void
    {
        $eventId = '20250101-LD-'.str_repeat('b', 20);
        $this->stageDir($eventId, files: 1);

        $rows = $this->actingAs($this->rootUser())
            ->get(route('admin.orphaned-uploads.index'))
            ->assertOk()
            ->viewData('orphans');

        $row = collect($rows->items())->firstWhere('event_id', $eventId);

        $this->assertStringContainsString('KB', $row['size_human']);
        $this->assertSame(0, $row['hidden_previews']);
    }
}
