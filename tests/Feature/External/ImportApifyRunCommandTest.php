<?php

namespace Tests\Feature\External;

use App\Console\Commands\External\ImportApifyRunCommand;
use App\Jobs\External\ImportApifyRunJob;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(ImportApifyRunCommand::class)]
class ImportApifyRunCommandTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.apify.token', 'tok');
        config()->set('services.apify.base_url', 'https://api.apify.com/v2');
    }

    public function test_it_resolves_dataset_from_run_and_dispatches(): void
    {
        Bus::fake();

        Http::fake([
            'api.apify.com/v2/actor-runs/run123*' => Http::response([
                'data' => ['defaultDatasetId' => 'ds999'],
            ]),
        ]);

        $this->artisan('app:import-apify', ['run' => 'run123'])
            ->assertSuccessful();

        Bus::assertDispatched(ImportApifyRunJob::class, function (ImportApifyRunJob $job) {
            return $job->datasetId === 'ds999' && $job->runId === 'run123';
        });
    }

    public function test_it_uses_dataset_option_without_run_lookup(): void
    {
        Bus::fake();
        Http::fake();

        $this->artisan('app:import-apify', ['run' => 'run123', '--dataset' => 'dsManual'])
            ->assertSuccessful();

        Http::assertNothingSent();
        Bus::assertDispatched(ImportApifyRunJob::class, function (ImportApifyRunJob $job) {
            return $job->datasetId === 'dsManual' && $job->runId === 'run123';
        });
    }

    public function test_it_fails_when_run_has_no_dataset(): void
    {
        Bus::fake();

        Http::fake([
            'api.apify.com/v2/actor-runs/*' => Http::response(['data' => []]),
        ]);

        $this->expectExceptionMessage('has no default dataset');

        $this->artisan('app:import-apify', ['run' => 'runX']);

        Bus::assertNotDispatched(ImportApifyRunJob::class);
    }
}
