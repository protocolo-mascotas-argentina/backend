<?php

namespace Tests\Feature;

use App\Console\Commands\ExportMeidamStandard;
use App\Services\Standards\MeidamPublication;
use App\Services\Standards\MeidamStandard;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\URL;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(MeidamPublication::class)]
#[CoversClass(ExportMeidamStandard::class)]
class MeidamPublicationTest extends TestCase
{
    private string $checkout;

    protected function setUp(): void
    {
        parent::setUp();

        $this->checkout = storage_path('framework/testing/meidam-'.uniqid());
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->checkout);

        parent::tearDown();
    }

    public function test_the_spec_repository_publishes_what_this_app_renders(): void
    {
        $dist = config('biz.meidam.path').'/dist';
        $files = app(MeidamPublication::class)->files();

        $this->assertNotEmpty($files);

        foreach ($files as $path => $contents) {
            $this->assertFileExists("{$dist}/{$path}", "dist/{$path} is missing: run app:export-meidam-standard in the spec repository.");
            $this->assertSame($contents, File::get("{$dist}/{$path}"), "dist/{$path} drifted from the renderer: run app:export-meidam-standard in the spec repository.");
        }

        $published = collect(File::allFiles($dist))->map(fn (\SplFileInfo $file): string => str_replace($dist.'/', '', $file->getPathname()));

        $this->assertEqualsCanonicalizing(array_keys($files), $published->all(), 'dist holds files for versions that no longer exist.');
    }

    public function test_every_version_publishes_its_schema_and_markdown(): void
    {
        $files = app(MeidamPublication::class)->files();

        foreach (app(MeidamStandard::class)->versions() as $version) {
            $this->assertArrayHasKey("standard/{$version}/pet.schema.json", $files);
            $this->assertArrayHasKey("standard/{$version}/README.md", $files);
        }
    }

    public function test_published_files_point_at_the_canonical_domain(): void
    {
        config(['biz.meidam.canonical_url' => 'https://estandar.example']);
        $version = app(MeidamStandard::class)->latest();

        $files = app(MeidamPublication::class)->files();
        $schema = json_decode($files["standard/{$version}/pet.schema.json"], true);

        $this->assertStringStartsWith('https://estandar.example/', $schema['$id']);
        $this->assertStringNotContainsString(config('app.url').'/', $files["standard/{$version}/README.md"]);
        $this->assertStringStartsWith(config('app.url'), route('developers.index'), 'The canonical root leaked into the app URLs.');
    }

    public function test_the_served_schema_matches_the_published_one_on_the_canonical_domain(): void
    {
        URL::forceRootUrl(config('biz.meidam.canonical_url'));
        URL::forceScheme('https');
        $version = app(MeidamStandard::class)->latest();

        $served = $this->get(route('developers.standard.schema', ['version' => $version]))->assertOk()->getContent();

        $this->assertSame(app(MeidamPublication::class)->files()["standard/{$version}/pet.schema.json"], $served."\n");
    }

    public function test_the_export_writes_every_file_and_drops_stale_ones(): void
    {
        File::ensureDirectoryExists($this->checkout.'/dist/standard/9.9.9');
        File::put($this->checkout.'/dist/standard/9.9.9/README.md', 'stale');

        $this->artisan('app:export-meidam-standard', ['--path' => $this->checkout])->assertSuccessful();

        foreach (app(MeidamPublication::class)->files() as $path => $contents) {
            $this->assertSame($contents, File::get("{$this->checkout}/dist/{$path}"));
        }

        $this->assertDirectoryDoesNotExist($this->checkout.'/dist/standard/9.9.9');
    }

    public function test_the_export_refuses_the_composer_installed_copy(): void
    {
        $this->artisan('app:export-meidam-standard', ['--path' => base_path('vendor/protocolo-mascotas-argentina/meidam-ar')])->assertFailed();
    }
}
