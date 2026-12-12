<?php

namespace Database\Factories;

use App\Models\Meetup;
use App\Utils\Enums\MeetupAudience;
use App\Utils\Enums\MeetupModality;
use App\Utils\Enums\MeetupStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Meetup>
 */
class MeetupFactory extends Factory
{
    protected $model = Meetup::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => 'Charla '.$this->faker->unique()->words(3, true),
            'summary' => $this->faker->sentence(),
            'description' => $this->faker->paragraph(),
            'host_name' => $this->faker->name(),
            'starts_at' => now()->addWeek()->setTime(19, 0),
            'duration_minutes' => 90,
            'modality' => MeetupModality::InPerson,
            'venue_name' => 'Centro Cultural '.$this->faker->lastName(),
            'address' => $this->faker->streetAddress(),
            'city' => 'Rosario',
            'province' => 'Santa Fe',
            'maps_url' => null,
            'virtual_url' => null,
            'whatsapp_url' => 'https://chat.whatsapp.com/'.$this->faker->regexify('[A-Za-z0-9]{22}'),
            'capacity' => null,
            'audiences' => [MeetupAudience::Rescuers],
            'status' => MeetupStatus::Draft,
        ];
    }

    public function published(): static
    {
        return $this->state(fn (): array => [
            'status' => MeetupStatus::Published,
            'published_at' => now()->subDay(),
        ]);
    }

    public function cancelled(): static
    {
        return $this->published()->state(fn (): array => [
            'status' => MeetupStatus::Cancelled,
            'cancelled_at' => now(),
            'cancellation_reason' => 'Problemas con el lugar',
        ]);
    }

    public function virtual(): static
    {
        return $this->state(fn (): array => [
            'modality' => MeetupModality::Virtual,
            'venue_name' => null,
            'address' => null,
            'city' => null,
            'province' => null,
            'virtual_url' => 'https://meet.google.com/abc-defg-hij',
        ]);
    }

    public function past(): static
    {
        return $this->state(fn (): array => [
            'starts_at' => now()->subWeek()->setTime(19, 0),
        ]);
    }

    public function inProgress(): static
    {
        return $this->state(fn (): array => [
            'starts_at' => now()->subMinutes(30),
        ]);
    }
}
