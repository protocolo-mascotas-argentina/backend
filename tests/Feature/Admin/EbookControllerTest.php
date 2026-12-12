<?php

namespace Tests\Feature\Admin;

use App\Models\Ebook;
use App\Models\User;
use App\Utils\Enums\EbookStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(\App\Http\Controllers\Admin\EbookController::class)]
class EbookControllerTest extends TestCase
{
    use DatabaseTransactions;

    private function createAdminUser(): User
    {
        return User::factory()->create();
    }

    public function test_admin_can_view_ebooks_index(): void
    {
        $user = $this->createAdminUser();

        $response = $this->actingAs($user)->get(route('admin.ebooks.index'));

        $response->assertOk();
        $response->assertViewIs('admin.ebooks.index');
    }

    public function test_admin_can_view_ebooks_list_with_ebooks(): void
    {
        $user = $this->createAdminUser();
        $ebook = Ebook::factory()->create(['author_id' => $user->id]);

        $response = $this->actingAs($user)->get(route('admin.ebooks.index'));

        $response->assertOk();
        $response->assertSee($ebook->title);
    }

    public function test_admin_can_view_create_ebook_form(): void
    {
        $user = $this->createAdminUser();

        $response = $this->actingAs($user)->get(route('admin.ebooks.create'));

        $response->assertOk();
        $response->assertViewIs('admin.ebooks.create');
    }

    public function test_admin_can_create_ebook(): void
    {
        $user = $this->createAdminUser();

        $response = $this->actingAs($user)->post(route('admin.ebooks.store'), [
            'title' => 'Test Ebook Title',
            'content' => "## Chapter 1\n\nFirst chapter content.\n\n## Chapter 2\n\nSecond chapter content.",
            'status' => EbookStatus::Draft->value,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('ebooks', [
            'title' => 'Test Ebook Title',
            'author_id' => $user->id,
        ]);
    }

    public function test_ebook_slug_is_auto_generated(): void
    {
        $user = $this->createAdminUser();

        $this->actingAs($user)->post(route('admin.ebooks.store'), [
            'title' => 'My Test Ebook Title',
            'content' => "## Chapter 1\n\nContent here.",
            'status' => EbookStatus::Draft->value,
        ]);

        $this->assertDatabaseHas('ebooks', [
            'slug' => 'my-test-ebook-title',
        ]);
    }

    public function test_ebook_chapters_are_auto_parsed(): void
    {
        $user = $this->createAdminUser();

        $this->actingAs($user)->post(route('admin.ebooks.store'), [
            'title' => 'Test Ebook',
            'content' => "## First Chapter\n\nContent.\n\n## Second Chapter\n\nMore content.",
            'status' => EbookStatus::Draft->value,
        ]);

        $ebook = Ebook::where('title', 'Test Ebook')->first();
        $this->assertCount(2, $ebook->chapters);
        $this->assertEquals('First Chapter', $ebook->chapters[0]['title']);
        $this->assertEquals('Second Chapter', $ebook->chapters[1]['title']);
    }

    public function test_ebook_reading_time_is_calculated(): void
    {
        $user = $this->createAdminUser();

        // Create content with approximately 600 words (3 minutes at 200 wpm)
        $content = "## Chapter\n\n".str_repeat('word ', 600);

        $this->actingAs($user)->post(route('admin.ebooks.store'), [
            'title' => 'Test Ebook',
            'content' => $content,
            'status' => EbookStatus::Draft->value,
        ]);

        $ebook = Ebook::where('title', 'Test Ebook')->first();
        $this->assertGreaterThanOrEqual(3, $ebook->estimated_reading_minutes);
        $this->assertLessThanOrEqual(4, $ebook->estimated_reading_minutes);
    }

    public function test_admin_can_view_edit_ebook_form(): void
    {
        $user = $this->createAdminUser();
        $ebook = Ebook::factory()->create(['author_id' => $user->id]);

        $response = $this->actingAs($user)->get(route('admin.ebooks.edit', $ebook));

        $response->assertOk();
        $response->assertViewIs('admin.ebooks.edit');
        $response->assertSee($ebook->title);
    }

    public function test_admin_can_update_ebook(): void
    {
        $user = $this->createAdminUser();
        $ebook = Ebook::factory()->create(['author_id' => $user->id]);

        $response = $this->actingAs($user)->put(route('admin.ebooks.update', $ebook), [
            'title' => 'Updated Title',
            'content' => $ebook->content,
            'status' => EbookStatus::Published->value,
            'published_at' => now()->format('Y-m-d H:i'),
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('ebooks', [
            'id' => $ebook->id,
            'title' => 'Updated Title',
            'status' => EbookStatus::Published->value,
        ]);
    }

    public function test_admin_can_delete_ebook(): void
    {
        $user = $this->createAdminUser();
        $ebook = Ebook::factory()->create(['author_id' => $user->id]);

        $response = $this->actingAs($user)->delete(route('admin.ebooks.destroy', $ebook));

        $response->assertRedirect(route('admin.ebooks.index'));
        $this->assertSoftDeleted('ebooks', ['id' => $ebook->id]);
    }

    public function test_create_ebook_requires_title(): void
    {
        $user = $this->createAdminUser();

        $response = $this->actingAs($user)->post(route('admin.ebooks.store'), [
            'content' => "## Chapter\n\nContent.",
            'status' => EbookStatus::Draft->value,
        ]);

        $response->assertSessionHasErrors('title');
    }

    public function test_create_ebook_requires_content(): void
    {
        $user = $this->createAdminUser();

        $response = $this->actingAs($user)->post(route('admin.ebooks.store'), [
            'title' => 'Test Title',
            'status' => EbookStatus::Draft->value,
        ]);

        $response->assertSessionHasErrors('content');
    }

    public function test_create_ebook_requires_status(): void
    {
        $user = $this->createAdminUser();

        $response = $this->actingAs($user)->post(route('admin.ebooks.store'), [
            'title' => 'Test Title',
            'content' => "## Chapter\n\nContent.",
        ]);

        $response->assertSessionHasErrors('status');
    }

    public function test_guest_cannot_access_admin_ebooks(): void
    {
        $response = $this->get(route('admin.ebooks.index'));

        $response->assertRedirect(route('login'));
    }
}
