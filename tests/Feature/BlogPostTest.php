<?php

namespace Tests\Feature;

use App\Http\Controllers\BlogController;
use App\Models\BlogPost;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(BlogController::class)]
class BlogPostTest extends TestCase
{
    use RefreshDatabase;

    public function test_blog_index_page_displays_published_posts(): void
    {
        $user = User::factory()->create();
        $publishedPost = BlogPost::factory()->create([
            'author_id' => $user->id,
            'published_at' => now()->subDay(),
        ]);
        $draftPost = BlogPost::factory()->create([
            'author_id' => $user->id,
            'published_at' => null,
        ]);

        $response = $this->get(route('blog.index'));

        $response->assertStatus(200);
        $response->assertSee($publishedPost->title);
        $response->assertDontSee($draftPost->title);
    }

    public function test_blog_show_page_displays_published_post(): void
    {
        $user = User::factory()->create();
        $post = BlogPost::factory()->create([
            'author_id' => $user->id,
            'title' => 'Test Blog Post Title',
            'content' => 'This is the test blog post content.',
            'published_at' => now()->subDay(),
        ]);

        $response = $this->get(route('blog.show', $post->slug));

        $response->assertStatus(200);
        $response->assertSee('Test Blog Post Title');
        $response->assertSee('This is the test blog post content.');
    }

    public function test_blog_show_page_does_not_display_draft_post(): void
    {
        $user = User::factory()->create();
        $post = BlogPost::factory()->create([
            'author_id' => $user->id,
            'published_at' => null,
        ]);

        $response = $this->get(route('blog.show', $post->slug));

        $response->assertStatus(404);
    }

    public function test_admin_can_create_blog_post(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('admin.blog.store'), [
            'title' => 'Test Blog Post',
            'content' => 'This is test content.',
            'published_at' => now()->format('Y-m-d\TH:i'),
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('blog_posts', [
            'title' => 'Test Blog Post',
            'author_id' => $user->id,
        ]);
    }

    public function test_admin_can_update_blog_post(): void
    {
        $user = User::factory()->create();
        $post = BlogPost::factory()->create([
            'author_id' => $user->id,
        ]);

        $response = $this->actingAs($user)->put(route('admin.blog.update', $post), [
            'title' => 'Updated Title',
            'content' => 'Updated content.',
            'published_at' => now()->format('Y-m-d\TH:i'),
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('blog_posts', [
            'id' => $post->id,
            'title' => 'Updated Title',
        ]);
    }

    public function test_admin_can_delete_blog_post(): void
    {
        $user = User::factory()->create();
        $post = BlogPost::factory()->create([
            'author_id' => $user->id,
        ]);

        $response = $this->actingAs($user)->delete(route('admin.blog.destroy', $post));

        $response->assertRedirect();
        $this->assertSoftDeleted('blog_posts', [
            'id' => $post->id,
        ]);
    }

    public function test_slug_is_auto_generated_if_not_provided(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('admin.blog.store'), [
            'title' => 'Test Blog Post Title',
            'content' => 'This is test content.',
            'published_at' => now()->format('Y-m-d\TH:i'),
        ]);

        $this->assertDatabaseHas('blog_posts', [
            'slug' => 'test-blog-post-title',
        ]);
    }
}
