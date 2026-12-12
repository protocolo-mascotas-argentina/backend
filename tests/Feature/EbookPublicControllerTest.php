<?php

namespace Tests\Feature;

use App\Models\Ebook;
use App\Models\User;
use App\Utils\Enums\EbookStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

#[CoversClass(\App\Http\Controllers\EbookController::class)]
class EbookPublicControllerTest extends TestCase
{
    use DatabaseTransactions;

    public function test_public_can_view_ebooks_index(): void
    {
        $response = $this->get(route('ebooks.index'));

        $response->assertOk();
        $response->assertViewIs('ebooks.index');
    }

    public function test_ebooks_index_shows_published_ebooks(): void
    {
        $user = User::factory()->create();
        $publishedEbook = Ebook::factory()->published()->create(['author_id' => $user->id]);

        $response = $this->get(route('ebooks.index'));

        $response->assertOk();
        $response->assertSee($publishedEbook->title);
    }

    public function test_ebooks_index_does_not_show_draft_ebooks(): void
    {
        $user = User::factory()->create();
        $draftEbook = Ebook::factory()->create([
            'author_id' => $user->id,
            'status' => EbookStatus::Draft,
        ]);

        $response = $this->get(route('ebooks.index'));

        $response->assertOk();
        $response->assertDontSee($draftEbook->title);
    }

    public function test_public_can_view_published_ebook_detail(): void
    {
        $user = User::factory()->create();
        $ebook = Ebook::factory()->published()->create(['author_id' => $user->id]);

        $response = $this->get(route('ebooks.show', $ebook->slug));

        $response->assertOk();
        $response->assertViewIs('ebooks.show');
        $response->assertSee($ebook->title);
    }

    public function test_public_cannot_view_draft_ebook(): void
    {
        $user = User::factory()->create();
        $ebook = Ebook::factory()->create([
            'author_id' => $user->id,
            'status' => EbookStatus::Draft,
        ]);

        $response = $this->get(route('ebooks.show', $ebook->slug));

        $response->assertNotFound();
    }

    public function test_ebook_show_displays_table_of_contents(): void
    {
        $user = User::factory()->create();
        $ebook = Ebook::factory()->published()->create([
            'author_id' => $user->id,
            'content' => "## First Chapter\n\nContent.\n\n## Second Chapter\n\nMore content.",
        ]);

        $response = $this->get(route('ebooks.show', $ebook->slug));

        $response->assertOk();
        $response->assertSee('First Chapter');
        $response->assertSee('Second Chapter');
    }

    public function test_public_can_access_ebook_reader(): void
    {
        $user = User::factory()->create();
        $ebook = Ebook::factory()->published()->create(['author_id' => $user->id]);

        $response = $this->get(route('ebooks.read', $ebook->slug));

        $response->assertOk();
        $response->assertViewIs('ebooks.read');
    }

    public function test_public_cannot_read_draft_ebook(): void
    {
        $user = User::factory()->create();
        $ebook = Ebook::factory()->create([
            'author_id' => $user->id,
            'status' => EbookStatus::Draft,
        ]);

        $response = $this->get(route('ebooks.read', $ebook->slug));

        $response->assertNotFound();
    }

    public function test_ebook_reader_shows_html_content(): void
    {
        $user = User::factory()->create();
        $ebook = Ebook::factory()->published()->create([
            'author_id' => $user->id,
            'content' => "## Test Chapter\n\nThis is test content.",
        ]);

        $response = $this->get(route('ebooks.read', $ebook->slug));

        $response->assertOk();
        $response->assertSee('Test Chapter');
        $response->assertSee('This is test content');
    }

    public function test_ebook_show_displays_reading_time(): void
    {
        $user = User::factory()->create();
        $ebook = Ebook::factory()->published()->create([
            'author_id' => $user->id,
        ]);

        $response = $this->get(route('ebooks.show', $ebook->slug));

        $response->assertOk();
        // The reading time is auto-calculated, check that it shows "min"
        $response->assertSee($ebook->estimated_reading_minutes.' min');
    }

    public function test_authenticated_user_sees_progress_on_show_page(): void
    {
        $user = User::factory()->create();
        $ebook = Ebook::factory()->published()->create(['author_id' => $user->id]);

        // Create progress
        $ebook->userProgress()->create([
            'user_id' => $user->id,
            'scroll_position' => 50,
            'status' => 'in_progress',
        ]);

        $response = $this->actingAs($user)->get(route('ebooks.show', $ebook->slug));

        $response->assertOk();
        $response->assertSee('50%');
    }

    public function test_admin_can_view_draft_ebook(): void
    {
        $adminRole = Role::firstOrCreate(['name' => 'admin']);
        $admin = User::factory()->create();
        $admin->assignRole($adminRole);

        $author = User::factory()->create();
        $ebook = Ebook::factory()->create([
            'author_id' => $author->id,
            'status' => EbookStatus::Draft,
        ]);

        $response = $this->actingAs($admin)->get(route('ebooks.show', $ebook->slug));

        $response->assertOk();
        $response->assertViewIs('ebooks.show');
        $response->assertSee($ebook->title);
    }

    public function test_moderator_can_view_draft_ebook(): void
    {
        $moderatorRole = Role::firstOrCreate(['name' => 'moderator']);
        $moderator = User::factory()->create();
        $moderator->assignRole($moderatorRole);

        $author = User::factory()->create();
        $ebook = Ebook::factory()->create([
            'author_id' => $author->id,
            'status' => EbookStatus::Draft,
        ]);

        $response = $this->actingAs($moderator)->get(route('ebooks.show', $ebook->slug));

        $response->assertOk();
        $response->assertViewIs('ebooks.show');
        $response->assertSee($ebook->title);
    }

    public function test_admin_can_read_draft_ebook(): void
    {
        $adminRole = Role::firstOrCreate(['name' => 'admin']);
        $admin = User::factory()->create();
        $admin->assignRole($adminRole);

        $author = User::factory()->create();
        $ebook = Ebook::factory()->create([
            'author_id' => $author->id,
            'status' => EbookStatus::Draft,
        ]);

        $response = $this->actingAs($admin)->get(route('ebooks.read', $ebook->slug));

        $response->assertOk();
        $response->assertViewIs('ebooks.read');
    }

    public function test_moderator_can_read_draft_ebook(): void
    {
        $moderatorRole = Role::firstOrCreate(['name' => 'moderator']);
        $moderator = User::factory()->create();
        $moderator->assignRole($moderatorRole);

        $author = User::factory()->create();
        $ebook = Ebook::factory()->create([
            'author_id' => $author->id,
            'status' => EbookStatus::Draft,
        ]);

        $response = $this->actingAs($moderator)->get(route('ebooks.read', $ebook->slug));

        $response->assertOk();
        $response->assertViewIs('ebooks.read');
    }

    public function test_regular_user_cannot_view_draft_ebook(): void
    {
        $user = User::factory()->create();
        $author = User::factory()->create();
        $ebook = Ebook::factory()->create([
            'author_id' => $author->id,
            'status' => EbookStatus::Draft,
        ]);

        $response = $this->actingAs($user)->get(route('ebooks.show', $ebook->slug));

        $response->assertNotFound();
    }

    public function test_regular_user_cannot_read_draft_ebook(): void
    {
        $user = User::factory()->create();
        $author = User::factory()->create();
        $ebook = Ebook::factory()->create([
            'author_id' => $author->id,
            'status' => EbookStatus::Draft,
        ]);

        $response = $this->actingAs($user)->get(route('ebooks.read', $ebook->slug));

        $response->assertNotFound();
    }
}
