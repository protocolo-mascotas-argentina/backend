<?php

namespace Database\Factories;

use App\Enums\ExchangePartnerStatus;
use App\Models\ExchangePartner;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ExchangePartner>
 */
class ExchangePartnerFactory extends Factory
{
    /**
     * A platform that asked for access and is waiting for approval.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => $this->faker->company(),
            'publisher' => $this->faker->unique()->domainName(),
            'contact_email' => $this->faker->safeEmail(),
            'purpose' => 'Cruzar nuestros casos de mascotas perdidas con los de Misión Mascota.',
            'status' => ExchangePartnerStatus::Pending,
            'abilities' => null,
            'terms_accepted_at' => now(),
        ];
    }

    /**
     * Approved, with the given abilities (all of them by default).
     *
     * @param  list<string>  $abilities
     */
    public function active(array $abilities = ExchangePartner::ABILITIES): static
    {
        return $this->state(fn (): array => [
            'status' => ExchangePartnerStatus::Active,
            'abilities' => $abilities,
            'approved_at' => now(),
        ]);
    }

    public function paused(): static
    {
        return $this->active()->state(fn (): array => [
            'status' => ExchangePartnerStatus::Paused,
            'paused_at' => now(),
        ]);
    }
}
