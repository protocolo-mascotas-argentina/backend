<?php

namespace Tests\Feature;

use App\Http\Controllers\PetController;
use App\Models\BlogPost;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(PetController::class)]
class PetProfileMarkdownResponseTest extends TestCase
{
    use DatabaseTransactions;

    private function makeLostPet(): Pet
    {
        $pet = Pet::factory()->create();
        LostPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'expires_at' => now()->addDays(10),
        ]);

        return $pet;
    }

    public function test_pet_profile_serves_html_by_default(): void
    {
        $pet = $this->makeLostPet();

        $response = $this->get(route('pet.profile', $pet));

        $response->assertOk();
        $this->assertStringContainsString('text/html', $response->headers->get('content-type'));
    }

    public function test_pet_profile_serves_markdown_via_accept_header(): void
    {
        $pet = $this->makeLostPet();

        $response = $this->get(route('pet.profile', $pet), ['Accept' => 'text/markdown']);

        $response->assertOk();
        $this->assertStringContainsString('text/markdown', $response->headers->get('content-type'));
    }

    public function test_pet_profile_serves_markdown_via_md_suffix(): void
    {
        $pet = $this->makeLostPet();

        $response = $this->get(route('pet.profile', $pet).'.md');

        $response->assertOk();
        $this->assertStringContainsString('text/markdown', $response->headers->get('content-type'));
    }

    public function test_pet_profile_serves_markdown_to_ai_user_agent(): void
    {
        $pet = $this->makeLostPet();

        $response = $this->get(route('pet.profile', $pet), ['User-Agent' => 'ClaudeBot/1.0']);

        $response->assertOk();
        $this->assertStringContainsString('text/markdown', $response->headers->get('content-type'));
    }

    public function test_pet_profile_markdown_includes_ai_note(): void
    {
        $pet = $this->makeLostPet();

        $response = $this->get(route('pet.profile', $pet).'.md');

        $response->assertOk();
        $response->assertSee('no inventes datos de contacto del dueño', false);
    }

    public function test_landing_page_markdown_includes_ai_note(): void
    {
        $response = $this->get(route('home'), ['Accept' => 'text/markdown']);

        $response->assertOk();
        $this->assertStringContainsString('text/markdown', $response->headers->get('content-type'));
        $response->assertSee('Misión Mascota es una red de ayuda a mascotas perdidas en Argentina', false);
    }

    public function test_lost_listing_serves_markdown_via_md_suffix(): void
    {
        $response = $this->get(route('listing.lost.index').'.md');

        $response->assertOk();
        $this->assertStringContainsString('text/markdown', $response->headers->get('content-type'));
    }

    public function test_found_listing_serves_markdown_via_accept_header(): void
    {
        $response = $this->get(route('listing.found.index'), ['Accept' => 'text/markdown']);

        $response->assertOk();
        $this->assertStringContainsString('text/markdown', $response->headers->get('content-type'));
    }

    public function test_seen_listing_serves_markdown_via_md_suffix(): void
    {
        $response = $this->get(route('listing.seen.index').'.md');

        $response->assertOk();
        $this->assertStringContainsString('text/markdown', $response->headers->get('content-type'));
    }

    public function test_blog_index_serves_markdown_via_md_suffix(): void
    {
        $response = $this->get(route('blog.index').'.md');

        $response->assertOk();
        $this->assertStringContainsString('text/markdown', $response->headers->get('content-type'));
    }

    public function test_blog_post_serves_markdown_via_accept_header(): void
    {
        $post = BlogPost::factory()->create([
            'author_id' => User::factory()->create()->id,
            'published_at' => now()->subDay(),
        ]);

        $response = $this->get(route('blog.show', $post->slug), ['Accept' => 'text/markdown']);

        $response->assertOk();
        $this->assertStringContainsString('text/markdown', $response->headers->get('content-type'));
    }
}
