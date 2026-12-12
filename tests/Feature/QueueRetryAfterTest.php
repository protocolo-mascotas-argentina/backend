<?php

namespace Tests\Feature;

use App\Jobs\ProcessPetComparisonsJob;
use App\Jobs\ProcessPetSightseeingsJob;
use App\Jobs\ScanGrowingRadiiJob;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * A worker that dies mid-job leaves its row reserved. Once retry_after elapses
 * the next worker pops that row as a fresh attempt, so a retry_after below the
 * job's own timeout means a long job is re-attempted while it is still running.
 */
#[CoversNothing]
class QueueRetryAfterTest extends TestCase
{
    /** @return array<string, array{class-string}> */
    public static function longRunningJobs(): array
    {
        return [
            'comparisons' => [ProcessPetComparisonsJob::class],
            'sightseeings' => [ProcessPetSightseeingsJob::class],
            'growing radii' => [ScanGrowingRadiiJob::class],
        ];
    }

    #[DataProvider('longRunningJobs')]
    public function test_retry_after_outlives_the_job_timeout(string $jobClass): void
    {
        $retryAfter = config('queue.connections.database.retry_after');
        $timeout = (new $jobClass)->timeout;

        $this->assertGreaterThan(
            $timeout,
            $retryAfter,
            "queue retry_after ({$retryAfter}s) must exceed the {$jobClass} timeout ({$timeout}s)"
        );
    }
}
