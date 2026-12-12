<?php

namespace Database\Factories;

use App\Models\SocialGroupCandidate;
use App\Utils\Enums\SocialGroupCandidateStatus;
use App\Utils\Enums\SocialPlatform;
use App\Utils\Enums\Species;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SocialGroupCandidate>
 */
class SocialGroupCandidateFactory extends Factory
{
    protected $model = SocialGroupCandidate::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Perdidos y encontrados '.fake()->city(),
            'platform' => SocialPlatform::FACEBOOK,
            'url' => 'https://www.facebook.com/groups/'.fake()->unique()->slug(),
            'description' => fake()->sentence(),
            'species' => Species::ANY,
            'area_label' => fake()->city(),
            'center_lat' => -32.9442,
            'center_lng' => -60.6505,
            'radius_km' => 20,
            'confidence' => fake()->numberBetween(60, 95),
            'query' => 'Rosario, Santa Fe',
            'status' => SocialGroupCandidateStatus::PENDING,
        ];
    }

    public function status(SocialGroupCandidateStatus $status): static
    {
        return $this->state(fn (): array => [
            'status' => $status,
            'reviewed_at' => $status->isResolved() ? now() : null,
        ]);
    }
}
