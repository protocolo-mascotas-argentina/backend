<?php

namespace Database\Factories;

use App\Utils\Enums\ReadingStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\UserEbookProgress>
 */
class UserEbookProgressFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => \App\Models\User::factory(),
            'ebook_id' => \App\Models\Ebook::factory(),
            'current_chapter_id' => null,
            'scroll_position' => 0,
            'reading_time_seconds' => 0,
            'status' => ReadingStatus::NotStarted,
            'started_at' => null,
            'last_read_at' => null,
            'completed_at' => null,
        ];
    }

    /**
     * Indicate that reading has started.
     */
    public function started(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ReadingStatus::InProgress,
            'scroll_position' => fake()->numberBetween(1, 50),
            'reading_time_seconds' => fake()->numberBetween(60, 1800),
            'started_at' => now()->subDays(fake()->numberBetween(1, 7)),
            'last_read_at' => now()->subHours(fake()->numberBetween(1, 48)),
        ]);
    }

    /**
     * Indicate that reading is in progress.
     */
    public function inProgress(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ReadingStatus::InProgress,
            'scroll_position' => fake()->numberBetween(20, 80),
            'reading_time_seconds' => fake()->numberBetween(300, 3600),
            'started_at' => now()->subDays(fake()->numberBetween(1, 14)),
            'last_read_at' => now()->subHours(fake()->numberBetween(1, 72)),
        ]);
    }

    /**
     * Indicate that reading is completed.
     */
    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ReadingStatus::Completed,
            'scroll_position' => 100,
            'reading_time_seconds' => fake()->numberBetween(1800, 7200),
            'started_at' => now()->subDays(fake()->numberBetween(7, 30)),
            'last_read_at' => now()->subDays(fake()->numberBetween(1, 7)),
            'completed_at' => now()->subDays(fake()->numberBetween(1, 7)),
        ]);
    }
}
