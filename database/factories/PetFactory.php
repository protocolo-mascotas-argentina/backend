<?php

namespace Database\Factories;

use App\Models\Pet;
use App\Utils\Enums\Gender;
use App\Utils\Enums\Neutered;
use App\Utils\Enums\Species;
use Illuminate\Database\Eloquent\Factories\Factory;

class PetFactory extends Factory
{
    protected $model = Pet::class;

    public function definition(): array
    {
        return [
            'species' => $this->faker->randomElement([Species::DOG->value, Species::CAT->value]),
            'name' => $this->faker->firstName,
            'name_response' => $this->faker->boolean ? true : false,
            'size' => $this->faker->randomElement([1, 2, 3, 4, 5]),
            'colors' => $this->faker->colorName,
            'coat_color_1' => strtoupper($this->faker->safeColorName),
            'coat_color_2' => strtoupper($this->faker->safeColorName),
            'coat_color_3' => strtoupper($this->faker->safeColorName),
            'eyes_color' => $this->faker->safeColorName,
            'coat_length' => $this->faker->randomElement([1, 2, 3]),
            'description' => $this->faker->sentence,
            'date_of_birth' => $this->faker->dateTimeBetween('-10 years', '-3 months'),
            'is_exact_dob' => $this->faker->boolean,
            'breed' => $this->faker->word,
            'gender' => $this->faker->randomElement([Gender::MALE->value, Gender::FEMALE->value, Gender::UNDETERMINED->value]),
            'tail_length' => $this->faker->randomElement([0, 1]),
            'is_neutered' => $this->faker->randomElement([Neutered::YES->value, Neutered::NO->value, Neutered::UNDETERMINED->value]),
            'collar' => $this->faker->randomElement(['Y', 'N']),
            'collar_color' => $this->faker->safeColorName,
            'collar_description' => $this->faker->sentence,
            'is_pure_bred' => $this->faker->boolean,
            'breed_id' => null, // set manually if needed
        ];
    }
}
