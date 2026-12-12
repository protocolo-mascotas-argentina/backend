<?php

namespace Database\Factories;

use App\Models\AiUsageEvent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AiUsageEvent>
 */
class AiUsageEventFactory extends Factory
{
    protected $model = AiUsageEvent::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'channel' => $this->faker->randomElement([AiUsageEvent::CHANNEL_API, AiUsageEvent::CHANNEL_MCP]),
            'action' => $this->faker->randomElement(['pets.index', 'pets.show', 'meta', 'search_pets', 'get_pet', 'list_vocabulary']),
            'ip_address' => $this->faker->ipv4(),
            'filters' => null,
            'created_at' => now(),
        ];
    }

    public function api(): static
    {
        return $this->state(['channel' => AiUsageEvent::CHANNEL_API]);
    }

    public function mcp(): static
    {
        return $this->state(['channel' => AiUsageEvent::CHANNEL_MCP]);
    }
}
