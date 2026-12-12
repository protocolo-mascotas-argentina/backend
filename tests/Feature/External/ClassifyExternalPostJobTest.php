<?php

namespace Tests\Feature\External;

use App\Jobs\External\ClassifyExternalPostJob;
use App\Jobs\External\ProcessExternalPostJob;
use App\Models\ExternalPost;
use App\Services\External\ExternalPostClassifier;
use App\Utils\Enums\ExternalPostStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Mockery;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(ClassifyExternalPostJob::class)]
class ClassifyExternalPostJobTest extends TestCase
{
    use RefreshDatabase;

    private function fakeClassifier(array $classification): void
    {
        $classifier = Mockery::mock(ExternalPostClassifier::class);
        $classifier->shouldReceive('classify')->andReturn($classification);
        $this->instance(ExternalPostClassifier::class, $classifier);
    }

    public function test_it_advances_to_processing_for_a_pet_post(): void
    {
        Bus::fake();

        $post = ExternalPost::factory()->create(['status' => ExternalPostStatus::Downloaded->value]);

        $this->fakeClassifier([
            'is_pet_post' => true,
            'post_type' => 'FOUND',
            'species' => 'CAT',
        ]);

        (new ClassifyExternalPostJob($post->id))->handle(app(ExternalPostClassifier::class));

        $post->refresh();
        $this->assertSame(ExternalPostStatus::Classified, $post->status);
        $this->assertSame('FOUND', $post->raw['classification']['post_type']);
        Bus::assertDispatched(ProcessExternalPostJob::class);
    }

    public function test_it_skips_a_non_pet_post(): void
    {
        Bus::fake();

        $post = ExternalPost::factory()->create(['status' => ExternalPostStatus::Downloaded->value]);

        $this->fakeClassifier(['is_pet_post' => false]);

        (new ClassifyExternalPostJob($post->id))->handle(app(ExternalPostClassifier::class));

        $post->refresh();
        $this->assertSame(ExternalPostStatus::Skipped, $post->status);
        Bus::assertNotDispatched(ProcessExternalPostJob::class);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}
