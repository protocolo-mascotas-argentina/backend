<?php

namespace Database\Factories;

use App\Enums\NotificationType;
use App\Models\NotificationPreference;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NotificationPreference>
 */
class NotificationPreferenceFactory extends Factory
{
    protected $model = NotificationPreference::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'type' => NotificationType::MatchDetected,
            'enabled' => true,
            'muted' => false,
        ];
    }

    public function disabled(): self
    {
        return $this->state(fn (array $attributes): array => ['enabled' => false]);
    }

    public function muted(): self
    {
        return $this->state(fn (array $attributes): array => ['muted' => true]);
    }
}
