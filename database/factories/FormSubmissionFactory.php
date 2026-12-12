<?php

namespace Database\Factories;

use App\Models\FormSubmission;
use App\Models\User;
use App\Utils\Enums\FormType;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\FormSubmission>
 */
class FormSubmissionFactory extends Factory
{
    protected $model = FormSubmission::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'type' => FormType::LOST_DOG->value,
            'form_id' => $this->faker->numberBetween(1, 100),
            'event_id' => date('Ymd').'-LD-'.Str::random(20),
            'payload' => json_encode([
                'pet_name' => $this->faker->firstName(),
                'pet_breed' => 'Mestizo',
            ]),
            'ip_address' => $this->faker->ipv4(),
            'user_agent' => $this->faker->userAgent(),
        ];
    }
}
