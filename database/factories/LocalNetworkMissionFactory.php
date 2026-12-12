<?php

namespace Database\Factories;

use App\Models\LocalNetwork;
use App\Models\LocalNetworkMission;
use App\Utils\Enums\LocalNetworkMissionStatus;
use App\Utils\Enums\LocalNetworkMissionTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;

class LocalNetworkMissionFactory extends Factory
{
    protected $model = LocalNetworkMission::class;

    public function definition(): array
    {
        return [
            'local_network_id' => LocalNetwork::factory(),
            'pet_id' => null,
            'template' => LocalNetworkMissionTemplate::Custom,
            'title' => fake()->sentence(4),
            'body' => fake()->sentence(12),
            'status' => LocalNetworkMissionStatus::Open,
            'created_by' => null,
        ];
    }

    public function closed(): static
    {
        return $this->state(['status' => LocalNetworkMissionStatus::Closed]);
    }
}
