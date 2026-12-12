<?php

namespace Database\Factories;

use App\Models\FollowupAppClient;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FollowupAppClient>
 */
class FollowupAppClientFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'client_id' => (string) fake()->uuid(),
            'is_installed' => fake()->boolean(80),
            'installed_at' => now()->subDays(fake()->numberBetween(1, 60)),
            'is_subscribed' => fake()->boolean(60),
            'subscribed_at' => now()->subDays(fake()->numberBetween(1, 30)),
            'followed_count' => fake()->numberBetween(0, 20),
            'notifications_enabled' => fake()->boolean(50),
            'platform' => fake()->randomElement(['Linux', 'Android', 'iOS', 'Windows']),
            'app_version' => (string) fake()->numberBetween(100000, 999999),
            'last_seen_at' => now()->subMinutes(fake()->numberBetween(1, 10000)),
            'last_ip' => fake()->ipv4(),
            'last_user_agent' => fake()->userAgent(),
        ];
    }
}
