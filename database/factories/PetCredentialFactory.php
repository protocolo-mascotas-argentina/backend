<?php

namespace Database\Factories;

use App\Models\Contact;
use App\Models\Location;
use App\Models\Pet;
use App\Models\PetCredential;
use App\Models\User;
use App\Utils\Enums\CredentialExposure;
use App\Utils\Enums\CredentialPlan;
use App\Utils\Enums\CredentialStatus;
use App\Utils\Enums\Species;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<PetCredential>
 */
class PetCredentialFactory extends Factory
{
    protected $model = PetCredential::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'token' => date('Ymd').'-CD-'.Str::random(20),
            'card_type' => 'P',
            'species' => Species::DOG->value,
            'gender' => $this->faker->randomElement(['M', 'F']),
            'pet_name' => $this->faker->firstName(),
            'joined_at' => now()->subYears(2),
            'registered_at' => now(),
            'expires_at' => now()->addYear(),
            'contact_id' => Contact::factory(),
            'location_id' => Location::factory(),
            'acquisition_type' => 'A',
            'version' => 1,
            'privacy_level' => 2,
            'exposure' => CredentialExposure::Publica,
            'direct_access' => false,
            'plan' => CredentialPlan::Annual,
            'status' => CredentialStatus::Active,
            'user_id' => User::factory(),
        ];
    }

    public function forPet(?Pet $pet = null): static
    {
        return $this->state(fn (): array => [
            'petable_type' => Pet::class,
            'petable_id' => ($pet ?? Pet::factory()->create())->id,
        ]);
    }

    public function expired(int $daysAgo = 60): static
    {
        return $this->state(fn (): array => [
            'expires_at' => now()->subDays($daysAgo),
            'status' => CredentialStatus::Expired,
        ]);
    }

    public function inGrace(): static
    {
        return $this->state(fn (): array => [
            'expires_at' => now()->subDays(5),
            'status' => CredentialStatus::Grace,
        ]);
    }

    public function exposure(CredentialExposure $exposure): static
    {
        return $this->state(fn (): array => ['exposure' => $exposure]);
    }
}
