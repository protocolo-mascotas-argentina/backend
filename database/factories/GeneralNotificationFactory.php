<?php

namespace Database\Factories;

use App\Enums\NotificationType;
use App\Models\GeneralNotification;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GeneralNotification>
 */
class GeneralNotificationFactory extends Factory
{
    protected $model = GeneralNotification::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => NotificationType::Announcement,
            'title' => fake()->sentence(4),
            'body' => fake()->paragraph(),
            'url' => null,
            'published_at' => now()->subHour(),
            'expires_at' => null,
            'created_by' => null,
        ];
    }

    public function expired(): self
    {
        return $this->state(fn (array $attributes): array => [
            'published_at' => now()->subDays(10),
            'expires_at' => now()->subDay(),
        ]);
    }

    public function scheduled(): self
    {
        return $this->state(fn (array $attributes): array => [
            'published_at' => now()->addDay(),
        ]);
    }
}
