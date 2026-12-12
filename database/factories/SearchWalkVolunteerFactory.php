<?php

namespace Database\Factories;

use App\Models\Location;
use App\Models\SearchWalkVolunteer;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SearchWalkVolunteer>
 */
class SearchWalkVolunteerFactory extends Factory
{
    protected $model = SearchWalkVolunteer::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'location_id' => Location::factory(),
            'phone' => $this->faker->optional()->numerify('11########'),
            'opted_in_at' => now(),
        ];
    }
}
