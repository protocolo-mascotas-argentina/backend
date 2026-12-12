<?php

namespace Database\Factories;

use App\Enums\PostOwnershipOfferOrigin;
use App\Models\LostPet;
use App\Models\PostOwnershipOffer;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PostOwnershipOffer>
 */
class PostOwnershipOfferFactory extends Factory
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
            'origin' => PostOwnershipOfferOrigin::Staff,
            'to_user_id' => User::factory(),
            'offered_by_user_id' => User::factory(),
            'reason' => fake()->sentence(),
            'expires_at' => now()->addDays(7),
        ];
    }

    public function expired(): static
    {
        return $this->state(fn (): array => ['expires_at' => now()->subMinute()]);
    }
}
