<?php

namespace Database\Factories;

use App\Enums\JourneyStepSource;
use App\Enums\JourneyStepStatus;
use App\Models\JourneyProgress;
use App\Models\JourneyStep;
use App\Models\JourneyStepState;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<JourneyStepState>
 */
class JourneyStepStateFactory extends Factory
{
    protected $model = JourneyStepState::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'journey_progress_id' => JourneyProgress::factory(),
            'journey_step_id' => JourneyStep::factory(),
            'status' => JourneyStepStatus::Pending->value,
            'source' => JourneyStepSource::Manual->value,
            'due_at' => now()->subDay(),
        ];
    }

    public function done(): static
    {
        return $this->state(fn (): array => [
            'status' => JourneyStepStatus::Done->value,
            'completed_at' => now(),
        ]);
    }

    public function skipped(): static
    {
        return $this->state(fn (): array => ['status' => JourneyStepStatus::Skipped->value]);
    }

    public function snoozedUntil(\DateTimeInterface $until): static
    {
        return $this->state(fn (): array => [
            'status' => JourneyStepStatus::Snoozed->value,
            'snoozed_until' => $until,
        ]);
    }
}
