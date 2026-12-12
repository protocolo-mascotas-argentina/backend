<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\WebSearchImageController;
use App\Models\User;
use App\Models\WebSearchImage;
use App\Models\WebSearchRun;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(WebSearchImageController::class)]
class AdminWebSearchImageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Permission::create(['name' => 'manage posts']);
        Storage::fake('local');
    }

    private function admin(): User
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->givePermissionTo('manage posts');

        return $admin;
    }

    private function image(string $url = 'https://cdn.example.com/photo.jpg'): WebSearchImage
    {
        $run = WebSearchRun::factory()->create();

        return WebSearchImage::create([
            'web_search_run_id' => $run->id,
            'pet_id' => $run->pet_id,
            'image_url' => $url,
        ]);
    }

    public function test_guest_cannot_load_a_proxied_image(): void
    {
        $image = $this->image();

        $this->get(route('admin.web-search-image.proxy', $image))->assertRedirect(route('login'));
    }

    public function test_it_proxies_and_caches_the_source_image(): void
    {
        Http::fake([
            'cdn.example.com/*' => Http::response('rawbytes', 200, ['Content-Type' => 'image/jpeg']),
        ]);
        $image = $this->image();

        $this->actingAs($this->admin())
            ->get(route('admin.web-search-image.proxy', $image))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg');

        Storage::disk('local')->assertExists('web-search-images/'.$image->id);

        // Second request is served from disk cache, not re-fetched.
        $this->actingAs($this->admin())
            ->get(route('admin.web-search-image.proxy', $image))
            ->assertOk();

        Http::assertSentCount(1);
    }

    public function test_it_returns_404_for_a_non_image_response(): void
    {
        Http::fake([
            'cdn.example.com/*' => Http::response('<html>nope</html>', 200, ['Content-Type' => 'text/html']),
        ]);
        $image = $this->image();

        $this->actingAs($this->admin())
            ->get(route('admin.web-search-image.proxy', $image))
            ->assertNotFound();

        Storage::disk('local')->assertMissing('web-search-images/'.$image->id);
    }

    public function test_it_rejects_non_http_source_urls(): void
    {
        Http::fake();
        $image = $this->image('file:///etc/passwd');

        $this->actingAs($this->admin())
            ->get(route('admin.web-search-image.proxy', $image))
            ->assertNotFound();

        Http::assertNothingSent();
    }
}
