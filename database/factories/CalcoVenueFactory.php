<?php

namespace Database\Factories;

use App\Enums\CalcoVenueRegistrant;
use App\Enums\CalcoVenueType;
use App\Models\CalcoVenue;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CalcoVenue>
 */
class CalcoVenueFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = 'Veterinaria '.fake()->unique()->lastName();

        return [
            'registered_by' => User::factory(),
            'registrant' => CalcoVenueRegistrant::Difusor,
            'name' => $name,
            'type' => CalcoVenueType::Veterinary,
            'address' => 'Av. Corrientes 5000',
            'city' => 'CABA',
            'province' => 'Ciudad Autónoma de Buenos Aires',
            'social' => null,
            'calco_reference' => null,
            'dedupe_key' => CalcoVenue::dedupeKeyFor($name, 'CABA'),
            'owner_consent_at' => now(),
        ];
    }
}
