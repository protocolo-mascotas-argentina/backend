<?php

namespace Database\Factories;

use App\Enums\ReputationSignal;
use App\Models\ReputationEvent;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ReputationEvent>
 */
class ReputationEventFactory extends Factory
{
    /**
     * A staff bonus recorded today.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'signal' => ReputationSignal::StaffBonus,
            'weight' => 3,
            'reason' => fake()->sentence(),
            'occurred_at' => now(),
        ];
    }

    public function signal(ReputationSignal $signal, ?int $weight = null): static
    {
        return $this->state(fn (): array => [
            'signal' => $signal,
            'weight' => $signal->hasCustomWeight() ? ($weight ?? $signal->defaultWeight()) : null,
        ]);
    }
}
