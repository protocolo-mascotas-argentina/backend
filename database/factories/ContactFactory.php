<?php

namespace Database\Factories;

use App\Models\Contact;
use App\Models\Location;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ContactFactory extends Factory
{
    protected $model = Contact::class;

    public function definition(): array
    {
        return [
            'firstname' => $this->faker->firstName,
            'lastname' => $this->faker->lastName,
            'birthdate' => $this->faker->dateTimeBetween('-60 years', '-18 years')->format('Y-m-d'),
            'gender' => $this->faker->randomElement(['M', 'F']),
            'nin' => $this->faker->numerify('########'),
            'job' => $this->faker->jobTitle,
            'notes' => $this->faker->sentence,
            'email' => $this->faker->safeEmail,
            'mobile' => $this->faker->phoneNumber,
            'user_id' => User::factory(),
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Contact $contact) {
            $location = Location::factory()->create();

            $contact->locations()->attach($location->id, [
                'alias' => 'Principal',
                'notes' => 'Generado automáticamente',
                'default' => true,
            ]);
        });
    }
}
