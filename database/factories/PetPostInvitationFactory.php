<?php

namespace Database\Factories;

use App\Models\LostPet;
use App\Models\PetPostInvitation;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<PetPostInvitation>
 */
class PetPostInvitationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'post_type' => (new LostPet)->getMorphClass(),
            'post_id' => LostPet::factory(),
            'token_hash' => PetPostInvitation::hashToken(Str::random(40)),
            'created_by_user_id' => User::factory(),
            'expires_at' => now()->addHours(72),
        ];
    }

    public function expired(): static
    {
        return $this->state(fn (): array => ['expires_at' => now()->subMinute()]);
    }
}
