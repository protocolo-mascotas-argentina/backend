<?php

namespace Tests\Feature;

use App\Console\Commands\Background\GenerateSitemapCommand;
use App\Models\LostPet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(GenerateSitemapCommand::class)]
class GenerateSitemapCommandTest extends TestCase
{
    use RefreshDatabase;

    private string $path;

    protected function setUp(): void
    {
        parent::setUp();

        $this->path = storage_path('app/public/sitemap.xml');

        if (file_exists($this->path)) {
            unlink($this->path);
        }
    }

    public function test_it_writes_the_sitemap_without_touching_the_site_over_http(): void
    {
        Http::preventStrayRequests();

        $lostPet = LostPet::factory()->create([]);

        $this->artisan('sitemap:generate')->assertSuccessful();

        $this->assertFileExists($this->path);

        $xml = file_get_contents($this->path);

        $this->assertStringContainsString('<loc>'.route('pet.profile', $lostPet->petable).'</loc>', $xml);
        $this->assertStringContainsString('<loc>'.route('home').'</loc>', $xml);
    }

    public function test_the_crawl_is_opt_in(): void
    {
        $definition = (new GenerateSitemapCommand)->getDefinition();

        $this->assertTrue($definition->hasOption('crawl'));
        $this->assertFalse($definition->getOption('crawl')->acceptValue(), 'Crawling must be a flag, off unless asked for.');
    }
}
