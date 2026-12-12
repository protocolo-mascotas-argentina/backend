<?php

namespace Database\Factories;

use App\Models\SocialGroup;
use App\Utils\Enums\SocialGroupStatus;
use App\Utils\Enums\SocialPlatform;
use App\Utils\Enums\Species;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SocialGroup>
 */
class SocialGroupFactory extends Factory
{
    protected $model = SocialGroup::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Mascotas perdidas '.fake()->city(),
            'platform' => SocialPlatform::FACEBOOK,
            'url' => 'https://www.facebook.com/groups/'.fake()->unique()->slug(),
            'description' => fake()->sentence(),
            'species' => Species::ANY,
            'rating' => fake()->numberBetween(3, 5),
            'members_count' => fake()->numberBetween(500, 50000),
            'area_label' => fake()->city(),
            'center_lat' => -34.6037,
            'center_lng' => -58.3816,
            'radius_km' => 25,
            'status' => SocialGroupStatus::ACTIVE,
        ];
    }

    public function forSpecies(Species $species): static
    {
        return $this->state(fn (): array => ['species' => $species]);
    }

    public function at(float $lat, float $lng, int $radiusKm = 25): static
    {
        return $this->state(fn (): array => [
            'center_lat' => $lat,
            'center_lng' => $lng,
            'radius_km' => $radiusKm,
        ]);
    }

    public function hidden(): static
    {
        return $this->state(fn (): array => ['status' => SocialGroupStatus::HIDDEN]);
    }

    public function unrated(): static
    {
        return $this->state(fn (): array => ['rating' => null]);
    }
}
