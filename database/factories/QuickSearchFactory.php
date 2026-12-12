<?php

namespace Database\Factories;

use App\Models\QuickSearch;
use App\Models\User;
use App\Services\QuickSearch\QueryParser;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<QuickSearch>
 */
class QuickSearchFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $query = 'perdí mi perro '.fake()->colorName().' en '.fake()->city();

        return [
            'user_id' => User::factory(),
            'query' => $query,
            'query_hash' => QueryParser::hash($query),
            'parsed' => ['intent' => 'lost', 'species' => 'D'],
            'charged' => true,
            'fallback' => false,
            'results' => [],
            'results_count' => 0,
            'latency_ms' => fake()->numberBetween(300, 2000),
        ];
    }
}
