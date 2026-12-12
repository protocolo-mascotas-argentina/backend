<?php

namespace Tests\Feature\API;

use App\Models\Ebook;
use App\Models\User;
use App\Models\UserEbookProgress;
use App\Utils\Enums\ReadingStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(\App\Http\Controllers\API\EbookProgressController::class)]
class EbookProgressControllerTest extends TestCase
{
    use DatabaseTransactions;

    public function test_authenticated_user_can_get_progress(): void
    {
        $user = User::factory()->create();
        $author = User::factory()->create();
        $ebook = Ebook::factory()->published()->create(['author_id' => $author->id]);

        $response = $this->actingAs($user)->getJson("/api/ebooks/{$ebook->id}/progress");

        $response->assertOk();
        $response->assertJson([
            'status' => 'not_started',
            'scroll_position' => 0,
        ]);
    }

    public function test_authenticated_user_can_get_existing_progress(): void
    {
        $user = User::factory()->create();
        $author = User::factory()->create();
        $ebook = Ebook::factory()->published()->create(['author_id' => $author->id]);

        UserEbookProgress::create([
            'user_id' => $user->id,
            'ebook_id' => $ebook->id,
            'scroll_position' => 75,
            'reading_time_seconds' => 300,
            'status' => ReadingStatus::InProgress,
            'current_chapter_id' => 'chapter-2',
        ]);

        $response = $this->actingAs($user)->getJson("/api/ebooks/{$ebook->id}/progress");

        $response->assertOk();
        $response->assertJson([
            'status' => 'in_progress',
            'scroll_position' => 75,
            'reading_time_seconds' => 300,
            'current_chapter_id' => 'chapter-2',
        ]);
    }

    public function test_authenticated_user_can_update_progress(): void
    {
        $user = User::factory()->create();
        $author = User::factory()->create();
        $ebook = Ebook::factory()->published()->create(['author_id' => $author->id]);

        $response = $this->actingAs($user)->postJson("/api/ebooks/{$ebook->id}/progress", [
            'chapter_id' => 'chapter-1',
            'scroll_position' => 25,
            'additional_seconds' => 60,
        ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'status' => 'in_progress',
            'scroll_position' => 25,
        ]);

        $this->assertDatabaseHas('user_ebook_progress', [
            'user_id' => $user->id,
            'ebook_id' => $ebook->id,
            'current_chapter_id' => 'chapter-1',
            'scroll_position' => 25,
            'status' => 'in_progress',
        ]);
    }

    public function test_progress_accumulates_reading_time(): void
    {
        $user = User::factory()->create();
        $author = User::factory()->create();
        $ebook = Ebook::factory()->published()->create(['author_id' => $author->id]);

        // First update
        $this->actingAs($user)->postJson("/api/ebooks/{$ebook->id}/progress", [
            'additional_seconds' => 60,
        ]);

        // Second update
        $this->actingAs($user)->postJson("/api/ebooks/{$ebook->id}/progress", [
            'additional_seconds' => 120,
        ]);

        $progress = UserEbookProgress::where('user_id', $user->id)
            ->where('ebook_id', $ebook->id)
            ->first();

        $this->assertEquals(180, $progress->reading_time_seconds);
    }

    public function test_authenticated_user_can_mark_ebook_complete(): void
    {
        $user = User::factory()->create();
        $author = User::factory()->create();
        $ebook = Ebook::factory()->published()->create(['author_id' => $author->id]);

        $response = $this->actingAs($user)->postJson("/api/ebooks/{$ebook->id}/complete");

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'status' => 'completed',
        ]);

        $this->assertDatabaseHas('user_ebook_progress', [
            'user_id' => $user->id,
            'ebook_id' => $ebook->id,
            'status' => 'completed',
            'scroll_position' => 100,
        ]);
    }

    public function test_marking_complete_sets_completed_at_timestamp(): void
    {
        $user = User::factory()->create();
        $author = User::factory()->create();
        $ebook = Ebook::factory()->published()->create(['author_id' => $author->id]);

        $this->actingAs($user)->postJson("/api/ebooks/{$ebook->id}/complete");

        $progress = UserEbookProgress::where('user_id', $user->id)
            ->where('ebook_id', $ebook->id)
            ->first();

        $this->assertNotNull($progress->completed_at);
    }

    public function test_guest_cannot_get_progress(): void
    {
        $author = User::factory()->create();
        $ebook = Ebook::factory()->published()->create(['author_id' => $author->id]);

        $response = $this->getJson("/api/ebooks/{$ebook->id}/progress");

        $response->assertUnauthorized();
    }

    public function test_guest_cannot_update_progress(): void
    {
        $author = User::factory()->create();
        $ebook = Ebook::factory()->published()->create(['author_id' => $author->id]);

        $response = $this->postJson("/api/ebooks/{$ebook->id}/progress", [
            'scroll_position' => 50,
        ]);

        $response->assertUnauthorized();
    }

    public function test_guest_cannot_mark_complete(): void
    {
        $author = User::factory()->create();
        $ebook = Ebook::factory()->published()->create(['author_id' => $author->id]);

        $response = $this->postJson("/api/ebooks/{$ebook->id}/complete");

        $response->assertUnauthorized();
    }

    public function test_scroll_position_is_clamped_to_valid_range(): void
    {
        $user = User::factory()->create();
        $author = User::factory()->create();
        $ebook = Ebook::factory()->published()->create(['author_id' => $author->id]);

        // Try to set scroll position above 100
        $response = $this->actingAs($user)->postJson("/api/ebooks/{$ebook->id}/progress", [
            'scroll_position' => 150,
        ]);

        // Should fail validation
        $response->assertStatus(422);
    }

    public function test_update_progress_auto_starts_reading(): void
    {
        $user = User::factory()->create();
        $author = User::factory()->create();
        $ebook = Ebook::factory()->published()->create(['author_id' => $author->id]);

        $this->actingAs($user)->postJson("/api/ebooks/{$ebook->id}/progress", [
            'scroll_position' => 10,
        ]);

        $progress = UserEbookProgress::where('user_id', $user->id)
            ->where('ebook_id', $ebook->id)
            ->first();

        $this->assertEquals(ReadingStatus::InProgress, $progress->status);
        $this->assertNotNull($progress->started_at);
    }

    public function test_progress_updates_last_read_at(): void
    {
        $user = User::factory()->create();
        $author = User::factory()->create();
        $ebook = Ebook::factory()->published()->create(['author_id' => $author->id]);

        $this->actingAs($user)->postJson("/api/ebooks/{$ebook->id}/progress", [
            'scroll_position' => 10,
        ]);

        $progress = UserEbookProgress::where('user_id', $user->id)
            ->where('ebook_id', $ebook->id)
            ->first();

        $this->assertNotNull($progress->last_read_at);
    }
}
