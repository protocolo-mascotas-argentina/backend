<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Testimonial>
 */
class TestimonialFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'person_name' => fake()->name(),
            'pet_name' => fake()->firstName(),
            'case_number' => fake()->optional()->numerify('####'),
            'rating' => fake()->numberBetween(3, 5),
            'public_message' => fake()->paragraph(),
            'private_message' => fake()->optional()->paragraph(),
            'consent' => true,
            'approved' => true,
            'priority' => fake()->numberBetween(1, 10),
        ];
    }

    public function unapproved(): static
    {
        return $this->state(fn (array $attributes) => [
            'approved' => false,
        ]);
    }

    public function withoutConsent(): static
    {
        return $this->state(fn (array $attributes) => [
            'consent' => false,
        ]);
    }
}
