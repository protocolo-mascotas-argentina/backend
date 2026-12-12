<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Message>
 */
class MessageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'nin' => fake()->numerify('########'),
            'mobile' => fake()->phoneNumber(),
            'instagram' => '@'.fake()->userName(),
            'email' => fake()->safeEmail(),
            'body' => fake()->paragraph(),
            'internal' => json_encode([
                'ip' => fake()->ipv4(),
                'user_agent' => fake()->userAgent(),
            ]),
            'read_at' => null,
        ];
    }
}
