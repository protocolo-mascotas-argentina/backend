<?php

namespace Tests\Feature\External;

use App\Jobs\External\DownloadExternalPostImagesJob;
use App\Jobs\External\ImportApifyRunJob;
use App\Models\ExternalPost;
use App\Services\Apify\ApifyClient;
use App\Utils\Enums\ExternalPostStatus;
use App\Utils\Enums\Source;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Mockery;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(ImportApifyRunJob::class)]
class ImportApifyRunJobTest extends TestCase
{
    use RefreshDatabase;

    private function fakeApify(array $items): void
    {
        $client = Mockery::mock(ApifyClient::class);
        $client->shouldReceive('datasetItems')->andReturn($items);
        $this->instance(ApifyClient::class, $client);
    }

    public function test_it_creates_external_posts_and_dispatches_download(): void
    {
        Bus::fake();

        $this->fakeApify([
            [
                'shortCode' => 'ABC123',
                'url' => 'https://www.instagram.com/p/ABC123/',
                'ownerUsername' => 'refugio',
                'caption' => 'Perrito perdido',
                'images' => ['https://cdn/img.jpg'],
            ],
        ]);

        (new ImportApifyRunJob('ds1', 'run1'))->handle(app(ApifyClient::class));

        $post = ExternalPost::where('external_id', 'ABC123')->first();

        $this->assertNotNull($post);
        $this->assertSame(Source::Instagram, $post->source);
        $this->assertSame('refugio', $post->handle);
        $this->assertSame('run1', $post->apify_run_id);
        $this->assertNotEmpty($post->event_id);
        $this->assertStringContainsString('-IG-', $post->event_id);

        Bus::assertDispatched(DownloadExternalPostImagesJob::class);
    }

    public function test_it_is_idempotent_for_already_processed_posts(): void
    {
        Bus::fake();

        ExternalPost::factory()->create([
            'external_id' => 'DONE1',
            'status' => ExternalPostStatus::Processed->value,
            'event_id' => 'keep-me',
        ]);

        $this->fakeApify([
            ['shortCode' => 'DONE1', 'ownerUsername' => 'refugio'],
        ]);

        (new ImportApifyRunJob('ds1', 'run2'))->handle(app(ApifyClient::class));

        $this->assertSame(1, ExternalPost::where('external_id', 'DONE1')->count());
        $this->assertSame('keep-me', ExternalPost::where('external_id', 'DONE1')->first()->event_id);
        Bus::assertNotDispatched(DownloadExternalPostImagesJob::class);
    }

    public function test_it_skips_soft_deleted_posts_without_duplicating(): void
    {
        Bus::fake();

        $trashed = ExternalPost::factory()->create([
            'external_id' => 'Da1ZPNEjUYY',
            'status' => ExternalPostStatus::Pending->value,
        ]);
        $trashed->delete();

        $this->fakeApify([
            ['shortCode' => 'Da1ZPNEjUYY', 'ownerUsername' => 'refugio'],
        ]);

        (new ImportApifyRunJob('ds1', 'run3'))->handle(app(ApifyClient::class));

        $this->assertSame(1, ExternalPost::withTrashed()->where('external_id', 'Da1ZPNEjUYY')->count());
        $this->assertNull(ExternalPost::where('external_id', 'Da1ZPNEjUYY')->first());
        $this->assertTrue($trashed->fresh()->trashed());
        Bus::assertNotDispatched(DownloadExternalPostImagesJob::class);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}
