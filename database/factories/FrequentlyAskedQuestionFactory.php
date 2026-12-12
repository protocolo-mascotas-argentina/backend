<?php

namespace Database\Factories;

use App\Models\FrequentlyAskedQuestion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FrequentlyAskedQuestion>
 */
class FrequentlyAskedQuestionFactory extends Factory
{
    protected $model = FrequentlyAskedQuestion::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'question' => rtrim($this->faker->sentence(), '.').'?',
            'answer' => $this->faker->paragraph(),
            'position' => $this->faker->unique()->numberBetween(1, 500),
            'display_front' => true,
        ];
    }

    public function hidden(): static
    {
        return $this->state(fn (array $attributes): array => ['display_front' => false]);
    }
}
