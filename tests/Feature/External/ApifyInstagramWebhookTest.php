<?php

namespace Tests\Feature\External;

use App\Http\Controllers\API\ApifyInstagramWebhookController;
use App\Jobs\External\ImportApifyRunJob;
use Illuminate\Support\Facades\Bus;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(ApifyInstagramWebhookController::class)]
class ApifyInstagramWebhookTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.apify.webhook_secret', 'top-secret');
        config()->set('biz.external_import.enabled', true);
    }

    public function test_it_rejects_requests_with_a_wrong_secret(): void
    {
        Bus::fake();

        $response = $this->postJson(route('api.webhooks.apify.instagram'), [
            'resource' => ['defaultDatasetId' => 'ds123', 'id' => 'run123'],
        ], ['X-Apify-Webhook-Secret' => 'wrong']);

        $response->assertStatus(401);
        Bus::assertNotDispatched(ImportApifyRunJob::class);
    }

    public function test_it_dispatches_import_job_with_dataset_id(): void
    {
        Bus::fake();

        $response = $this->postJson(route('api.webhooks.apify.instagram'), [
            'eventType' => 'ACTOR.RUN.SUCCEEDED',
            'resource' => ['defaultDatasetId' => 'ds123', 'id' => 'run123'],
        ], ['X-Apify-Webhook-Secret' => 'top-secret']);

        $response->assertStatus(202);
        Bus::assertDispatched(ImportApifyRunJob::class, function (ImportApifyRunJob $job) {
            return $job->datasetId === 'ds123' && $job->runId === 'run123';
        });
    }

    public function test_it_returns_422_when_dataset_id_missing(): void
    {
        Bus::fake();

        $response = $this->postJson(route('api.webhooks.apify.instagram'), [
            'resource' => ['id' => 'run123'],
        ], ['X-Apify-Webhook-Secret' => 'top-secret']);

        $response->assertStatus(422);
        Bus::assertNotDispatched(ImportApifyRunJob::class);
    }
}
