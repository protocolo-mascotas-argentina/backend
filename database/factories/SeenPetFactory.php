<?php

namespace Database\Factories;

use App\Models\Contact;
use App\Models\Location;
use App\Models\Pet;
use App\Models\SeenPet;
use App\Models\User;
use App\Utils\Enums\Gender;
use App\Utils\Enums\PostStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

class SeenPetFactory extends Factory
{
    protected $model = SeenPet::class;

    public function definition(): array
    {
        return [
            'token' => strtoupper($this->faker->unique()->lexify('??????-??????')),
            'species' => $this->faker->randomElement(['dog', 'cat']),
            'pet_name' => $this->faker->sentence(3),
            'gender' => $this->faker->randomElement([Gender::MALE->value, Gender::FEMALE->value]),
            'seen_at' => $this->faker->dateTimeBetween('-30 days', 'now'),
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
        return $this->afterCreating(function (SeenPet $seenPet) {
            // Only create a Pet if one wasn't already provided
            if (! $seenPet->petable_id || ! $seenPet->petable) {
                $pet = Pet::factory()->create();
                $seenPet->petable()->associate($pet)->save();
            }
        });
    }
}
