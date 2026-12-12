<?php

namespace Database\Factories;

use App\Enums\WebSearchFrequency;
use App\Enums\WebSearchIntent;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\WebSearchSchedule;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WebSearchSchedule>
 */
class WebSearchScheduleFactory extends Factory
{
    protected $model = WebSearchSchedule::class;

    public function definition(): array
    {
        $post = LostPet::factory()->create();

        return [
            'post_type' => $post->getMorphClass(),
            'post_id' => $post->getKey(),
            'pet_id' => $post->petable_id,
            'intent' => WebSearchIntent::Origin,
            'enabled' => true,
            'frequency' => WebSearchFrequency::Daily,
            'last_run_at' => null,
        ];
    }

    public function disabled(): static
    {
        return $this->state(fn (): array => ['enabled' => false]);
    }

    public function forPost(LostPet|FoundPet $post, WebSearchIntent $intent): static
    {
        return $this->state(fn (): array => [
            'post_type' => $post->getMorphClass(),
            'post_id' => $post->getKey(),
            'pet_id' => $post->petable_id,
            'intent' => $intent,
        ]);
    }
}
