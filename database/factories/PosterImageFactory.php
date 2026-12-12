<?php

namespace Database\Factories;

use App\Enums\PosterTemplate;
use App\Models\PosterImage;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PosterImage>
 */
class PosterImageFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'submission_uuid' => $this->faker->uuid(),
            'template' => $this->faker->randomElement(PosterTemplate::cases())->value,
            'payload' => [
                'name' => $this->faker->firstName(),
                'zone' => $this->faker->city(),
                'date' => $this->faker->date(),
                'phone' => $this->faker->phoneNumber(),
                'description' => $this->faker->sentence(),
            ],
            'square_path' => 'posters/test/square.jpg',
            'vertical_path' => 'posters/test/vertical.jpg',
            'disk' => 'public',
        ];
    }
}
