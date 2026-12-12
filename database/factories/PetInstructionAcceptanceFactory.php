<?php

namespace Database\Factories;

use App\Models\PetInstructionAcceptance;
use App\Models\PetInstructionSet;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PetInstructionAcceptance>
 */
class PetInstructionAcceptanceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'pet_instruction_set_id' => PetInstructionSet::factory(),
            'revision' => 1,
            'accepted_at' => now(),
            'ip_address' => $this->faker->ipv4(),
            'user_agent' => $this->faker->userAgent(),
        ];
    }
}
