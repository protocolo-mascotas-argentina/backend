<?php

namespace Database\Factories;

use App\Models\LostPet;
use App\Models\MatchingShowcase;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MatchingShowcase>
 */
class MatchingShowcaseFactory extends Factory
{
    protected $model = MatchingShowcase::class;

    public function definition(): array
    {
        return [
            'lost_pet_id' => LostPet::factory(),
            'position' => 0,
            'owner_consulted' => false,
        ];
    }

    /**
     * A built snapshot that passes the publish rule, referencing the given
     * media and posts.
     *
     * @param  array<int, int>  $mediaIds
     * @param  array<int, string>  $postRefs
     */
    public function built(array $mediaIds = [], array $postRefs = []): static
    {
        return $this->state(fn (): array => [
            'snapshot' => [
                'version' => 1,
                'publishable' => true,
                'lost' => ['name' => 'Luna', 'photo' => 'https://example.test/luna.jpg', 'species' => 'dog', 'url' => null],
                'counts' => ['universe' => 120, 'species' => 60, 'dates' => 50, 'radius' => 20, 'traits' => 6, 'photo' => 3],
                'stages' => [],
                'tiles' => [],
                'finalists' => [],
                'per_day' => [],
            ],
            'warnings' => [],
            'media_ids' => $mediaIds,
            'post_refs' => $postRefs,
            'build_requested_at' => now()->subMinute(),
            'built_at' => now(),
        ]);
    }

    public function published(): static
    {
        return $this->built()->state(fn (): array => ['published_at' => now()]);
    }
}
