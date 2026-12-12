<?php

namespace Database\Factories;

use App\Models\LostPet;
use App\Models\PetPostMember;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PetPostMember>
 */
class PetPostMemberFactory extends Factory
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
            'user_id' => User::factory(),
            'joined_at' => now(),
        ];
    }
}
