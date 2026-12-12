<?php

namespace Database\Factories;

use App\Models\LocalNetwork;
use App\Models\LocalNetworkInvite;
use App\Models\User;
use App\Utils\Enums\LocalNetworkInviteStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

class LocalNetworkInviteFactory extends Factory
{
    protected $model = LocalNetworkInvite::class;

    public function definition(): array
    {
        return [
            'local_network_id' => LocalNetwork::factory(),
            'email' => $this->faker->unique()->safeEmail,
            'name' => $this->faker->name,
            'user_id' => null,
            'status' => LocalNetworkInviteStatus::Pending,
            'invited_by' => User::factory(),
            'sent_at' => now(),
            'expires_at' => now()->addDays(14),
        ];
    }
}
