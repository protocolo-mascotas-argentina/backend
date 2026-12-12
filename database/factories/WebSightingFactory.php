<?php

namespace Database\Factories;

use App\Enums\WebSearchIntent;
use App\Enums\WebSightingStatus;
use App\Models\Pet;
use App\Models\WebSighting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WebSighting>
 */
class WebSightingFactory extends Factory
{
    protected $model = WebSighting::class;

    public function definition(): array
    {
        $url = $this->faker->url();

        return [
            'pet_id' => Pet::factory(),
            'intent' => WebSearchIntent::Origin,
            'url' => $url,
            'url_hash' => WebSighting::hashUrl($url),
            'title' => $this->faker->sentence(4),
            'snippet' => $this->faker->sentence(12),
            'source' => $this->faker->randomElement(['facebook', 'instagram', 'otro']),
            'confidence' => $this->faker->numberBetween(60, 100),
            'matched' => $this->faker->randomElements(['raza', 'color', 'tamaño', 'zona', 'fecha'], 2),
            'status' => WebSightingStatus::Pending,
            'reviewed_by' => null,
            'reviewed_at' => null,
        ];
    }

    public function confirmed(): static
    {
        return $this->state(fn (): array => ['status' => WebSightingStatus::Confirmed]);
    }
}
