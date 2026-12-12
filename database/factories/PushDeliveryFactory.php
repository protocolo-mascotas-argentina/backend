<?php

namespace Database\Factories;

use App\Enums\NotificationType;
use App\Enums\PushDeliveryStatus;
use App\Models\PushDelivery;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PushDelivery>
 */
class PushDeliveryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'notification_id' => null,
            'type' => NotificationType::MatchDetected,
            'tag' => 'match_detected-'.fake()->lexify('????????????'),
            'url' => '/mascota/'.fake()->numberBetween(1, 9999),
            'status' => PushDeliveryStatus::Queued,
        ];
    }

    public function sent(int $devices = 1): static
    {
        return $this->state(fn (): array => ['status' => PushDeliveryStatus::Sent, 'devices_sent' => $devices]);
    }

    public function capped(): static
    {
        return $this->state(fn (): array => ['status' => PushDeliveryStatus::Capped]);
    }
}
