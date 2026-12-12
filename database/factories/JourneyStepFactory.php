<?php

namespace Database\Factories;

use App\Enums\DashboardPersona;
use App\Enums\JourneyPhase;
use App\Models\JourneyStep;
use App\Utils\Enums\Species;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<JourneyStep>
 */
class JourneyStepFactory extends Factory
{
    protected $model = JourneyStep::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'persona' => DashboardPersona::Family->value,
            'species' => Species::ANY->value,
            'phase' => JourneyPhase::Blitz->value,
            'position' => 0,
            'day_offset' => 0,
            'title' => $this->faker->sentence(4),
            'body' => $this->faker->paragraph(),
            'cta_label' => null,
            'action_key' => null,
            'action_config' => null,
            'is_active' => true,
        ];
    }

    public function forSpecies(Species $species): static
    {
        return $this->state(fn (): array => ['species' => $species->value]);
    }

    public function onDay(int $dayOffset): static
    {
        return $this->state(fn (): array => ['day_offset' => $dayOffset]);
    }

    public function withAction(string $actionKey): static
    {
        return $this->state(fn (): array => ['action_key' => $actionKey]);
    }

    public function watchVideo(string $video = 'https://www.youtube.com/watch?v=dQw4w9WgXcQ'): static
    {
        return $this->state(fn (): array => [
            'action_key' => 'watch_video',
            'action_config' => ['video' => $video],
        ]);
    }

    public function transit(): static
    {
        return $this->state(fn (): array => ['persona' => DashboardPersona::Transit->value]);
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => ['is_active' => false]);
    }
}
