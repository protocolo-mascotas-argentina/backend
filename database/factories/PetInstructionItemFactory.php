<?php

namespace Database\Factories;

use App\Models\PetInstructionItem;
use App\Models\PetInstructionSet;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PetInstructionItem>
 */
class PetInstructionItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'pet_instruction_set_id' => PetInstructionSet::factory(),
            'icon' => 'paw',
            'title' => $this->faker->sentence(3),
            'body' => $this->faker->paragraph(),
            'position' => 1,
            'enabled' => true,
        ];
    }

    public function disabled(): static
    {
        return $this->state(['enabled' => false]);
    }
}
