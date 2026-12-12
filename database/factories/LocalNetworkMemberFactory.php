<?php

namespace Database\Factories;

use App\Models\LocalNetwork;
use App\Models\LocalNetworkMember;
use App\Models\User;
use App\Utils\Enums\LocalNetworkMemberRole;
use App\Utils\Enums\LocalNetworkMemberStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

class LocalNetworkMemberFactory extends Factory
{
    protected $model = LocalNetworkMember::class;

    public function definition(): array
    {
        return [
            'local_network_id' => LocalNetwork::factory(),
            'user_id' => User::factory(),
            'role' => LocalNetworkMemberRole::Member,
            'status' => LocalNetworkMemberStatus::Active,
            'joined_at' => now(),
        ];
    }

    public function pending(): static
    {
        return $this->state(['status' => LocalNetworkMemberStatus::Pending]);
    }
}
