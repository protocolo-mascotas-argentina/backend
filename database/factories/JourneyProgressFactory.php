<?php

namespace Database\Factories;

use App\Enums\DashboardPersona;
use App\Models\JourneyProgress;
use App\Models\Pet;
use App\Utils\Enums\Species;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<JourneyProgress>
 */
class JourneyProgressFactory extends Factory
{
    protected $model = JourneyProgress::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'pet_id' => Pet::factory(),
            'persona' => DashboardPersona::Family->value,
            'species' => Species::ANY->value,
            'anchor_at' => now()->subDays(7),
        ];
    }
}
