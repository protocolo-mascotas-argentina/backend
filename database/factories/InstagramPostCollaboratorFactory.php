<?php

namespace Database\Factories;

use App\Enums\InstagramCollaboratorReason;
use App\Enums\InstagramCollaboratorStatus;
use App\Models\Gathering;
use App\Models\InstagramPost;
use App\Models\InstagramPostCollaborator;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InstagramPostCollaborator>
 */
class InstagramPostCollaboratorFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'instagram_post_id' => InstagramPost::factory(),
            'gathering_id' => Gathering::factory(),
            'username' => $this->faker->lexify('grupo_??????'),
            'reason' => InstagramCollaboratorReason::Nearby,
            'distance_km' => 3.2,
            'status' => InstagramCollaboratorStatus::Pending,
            'invited_at' => now(),
        ];
    }

    public function status(InstagramCollaboratorStatus $status, bool $final = true): static
    {
        return $this->state(['status' => $status, 'final_at' => $final ? now() : null]);
    }
}
