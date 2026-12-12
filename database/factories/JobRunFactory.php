<?php

namespace Database\Factories;

use App\Enums\JobRunStatus;
use App\Models\JobRun;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<JobRun>
 */
class JobRunFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startedAt = now()->subMinutes(fake()->numberBetween(1, 600));

        return [
            'uuid' => (string) Str::uuid(),
            'job' => 'App\\Jobs\\ExampleJob',
            'connection' => 'database',
            'queue' => 'default',
            'attempt' => 1,
            'status' => JobRunStatus::Succeeded,
            'started_at' => $startedAt,
            'finished_at' => $startedAt->copy()->addSeconds(2),
            'duration_ms' => 2000,
        ];
    }

    public function forJob(string $job): static
    {
        return $this->state(fn () => ['job' => $job]);
    }

    public function failed(string $exception = 'RuntimeException: boom'): static
    {
        return $this->state(fn () => [
            'status' => JobRunStatus::Failed,
            'exception' => $exception,
        ]);
    }

    public function running(): static
    {
        return $this->state(fn () => [
            'status' => JobRunStatus::Running,
            'finished_at' => null,
            'duration_ms' => null,
        ]);
    }
}
