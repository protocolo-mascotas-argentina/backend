<?php

namespace Database\Factories;

use App\Enums\WebSearchIntent;
use App\Enums\WebSearchRunStatus;
use App\Models\LostPet;
use App\Models\WebSearchRun;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WebSearchRun>
 */
class WebSearchRunFactory extends Factory
{
    protected $model = WebSearchRun::class;

    public function definition(): array
    {
        $post = LostPet::factory()->create();

        return [
            'post_type' => $post->getMorphClass(),
            'post_id' => $post->getKey(),
            'pet_id' => $post->petable_id,
            'intent' => WebSearchIntent::Origin,
            'status' => WebSearchRunStatus::Completed,
            'source' => 'scheduled',
            'candidates_found' => $this->faker->numberBetween(0, 5),
            'error' => null,
            'triggered_by' => null,
            'started_at' => now()->subMinutes(2),
            'finished_at' => now()->subMinutes(1),
        ];
    }

    public function failed(): static
    {
        return $this->state(fn (): array => [
            'status' => WebSearchRunStatus::Failed,
            'candidates_found' => 0,
            'error' => 'Agent timed out',
        ]);
    }
}
