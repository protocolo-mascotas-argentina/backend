<?php

namespace Database\Factories;

use App\Models\Contact;
use App\Models\FoundPet;
use App\Models\Location;
use App\Models\Pet;
use App\Models\User;
use App\Utils\Enums\Gender;
use App\Utils\Enums\PostStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

class FoundPetFactory extends Factory
{
    protected $model = FoundPet::class;

    public function definition(): array
    {
        return [
            'token' => strtoupper($this->faker->unique()->lexify('??????-??????')),
            'species' => $this->faker->randomElement(['dog', 'cat']),
            'pet_name' => $this->faker->firstName,
            'gender' => $this->faker->randomElement([Gender::MALE->value, Gender::FEMALE->value]),
            'found_at' => $this->faker->dateTimeBetween('-30 days', 'now'),
            'reported_at' => now(),
            'contact_id' => Contact::factory(),
            'location_id' => Location::factory(),
            'additional_notes' => $this->faker->sentence,
            'petable_type' => Pet::class,
            'petable_id' => Pet::factory(),
            'user_id' => User::factory(),
            'status' => PostStatus::ACTIVE->value,
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (FoundPet $foundPet) {
            // Only create a Pet if one wasn't already provided
            if (! $foundPet->petable_id || ! $foundPet->petable) {
                $pet = Pet::factory()->create();
                $foundPet->petable()->associate($pet)->save();
            }
        });
    }
}
