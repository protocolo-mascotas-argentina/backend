<?php

namespace Database\Factories;

use App\Models\ReunitedPet;
use App\Utils\Enums\Gender;
use Illuminate\Database\Eloquent\Factories\Factory;

class ReunitedPetFactory extends Factory
{
    protected $model = ReunitedPet::class;

    public function definition(): array
    {
        return [
            'token' => strtoupper($this->faker->unique()->lexify('??????-??????')),
            'species' => $this->faker->randomElement(['dog', 'cat']),
            'gender' => $this->faker->randomElement([Gender::MALE->value, Gender::FEMALE->value]),
            'pet_name' => $this->faker->firstName,
            'reunited_at' => $this->faker->dateTimeBetween('-30 days', 'now'),
            'reported_at' => now(),
            'story' => $this->faker->paragraph,
            'source' => 'form',
            'lost_id' => null,
            'found_id' => null,
        ];
    }
}
