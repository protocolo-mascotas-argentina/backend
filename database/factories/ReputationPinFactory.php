<?php

namespace Database\Factories;

use App\Enums\ReputationLevel;
use App\Models\ReputationPin;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ReputationPin>
 */
class ReputationPinFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'level' => ReputationLevel::Silver,
            'reason' => fake()->sentence(),
        ];
    }
}
