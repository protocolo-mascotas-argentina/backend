<?php

namespace Database\Factories;

use App\Models\Location;
use Illuminate\Database\Eloquent\Factories\Factory;

class LocationFactory extends Factory
{
    protected $model = Location::class;

    public function definition(): array
    {
        $postalCode = $this->faker->postcode;

        return [
            'title' => $this->faker->company,
            'country' => 'Argentina',
            'state' => 'Buenos Aires',
            'city' => 'CABA',
            'zone' => $this->faker->citySuffix,
            'postal_code' => $postalCode,
            'street' => $this->faker->streetName,
            'number' => $this->faker->buildingNumber,
            'extra' => $this->faker->optional()->word,
            'floor' => $this->faker->optional()->numberBetween(1, 20),
            'apt' => $this->faker->optional()->randomLetter,
            'phone' => $this->faker->phoneNumber,
            'notes' => $this->faker->optional()->sentence,
            'lat' => $this->faker->latitude(-34.6, -34.5),
            'lng' => $this->faker->longitude(-58.5, -58.3),
            'formatted_address' => $this->faker->address,
            'accuracy' => $this->faker->randomFloat(1, 50, 100),
            'geocoding_response' => json_encode(['status' => 'OK']),
        ];
    }
}
