<?php

namespace Database\Factories;

use App\Models\ContactUnlock;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\PetComparison;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ContactUnlock>
 */
class ContactUnlockFactory extends Factory
{
    /**
     * A lost family looking at a found post through their comparison.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $lostPet = LostPet::factory()->create();
        $foundPet = FoundPet::factory()->create();

        $comparison = PetComparison::create([
            'lost_pet_id' => $lostPet->id,
            'found_pet_id' => $foundPet->id,
            'score' => 900,
            'match' => 92,
            'version' => 6,
        ]);

        return [
            'user_id' => User::factory(),
            'viewer_post_type' => $lostPet->getMorphClass(),
            'viewer_post_id' => $lostPet->id,
            'target_post_type' => $foundPet->getMorphClass(),
            'target_post_id' => $foundPet->id,
            'pair_type' => $comparison->getMorphClass(),
            'pair_id' => $comparison->id,
        ];
    }
}
