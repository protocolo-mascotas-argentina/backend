<?php

namespace Database\Factories;

use App\Models\LocalNetwork;
use App\Models\User;
use App\Utils\Enums\LocalNetworkStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

class LocalNetworkFactory extends Factory
{
    protected $model = LocalNetwork::class;

    public function definition(): array
    {
        return [
            'name' => 'Red Local '.$this->faker->city,
            'description' => $this->faker->sentence,
            'area_label' => $this->faker->citySuffix,
            'center_lat' => $this->faker->latitude(-34.6, -34.5),
            'center_lng' => $this->faker->longitude(-58.5, -58.3),
            'radius_km' => 5,
            'status' => LocalNetworkStatus::Forming,
            'created_by' => User::factory(),
        ];
    }
}
