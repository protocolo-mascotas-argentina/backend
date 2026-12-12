<?php

namespace Database\Factories;

use App\Models\LostPet;
use App\Models\SearchReport;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SearchReport>
 */
class SearchReportFactory extends Factory
{
    protected $model = SearchReport::class;

    public function definition(): array
    {
        return [
            'lost_pet_id' => LostPet::factory(),
        ];
    }

    /**
     * Built some days ago from a minimal snapshot.
     */
    public function built(int $daysAgo = 1): static
    {
        return $this->state(fn (): array => [
            'snapshot' => [
                'version' => 3,
                'lost' => ['name' => 'Luna', 'photo' => 'https://example.test/luna.jpg', 'species' => 'dog', 'female' => true, 'lost_on' => '1 de marzo de 2019', 'url' => null],
                'window' => ['start_day' => -7, 'end_day' => 10],
                'radius_km' => 60,
                'counts' => ['universe' => 120, 'species' => 60, 'sex' => 55, 'dates' => 50, 'radius' => 20, 'traits' => 6, 'photo' => 3],
                'stages' => [],
                'tiles' => [],
                'finalists' => [],
                'per_day' => [],
            ],
            'requested_at' => now()->subDays($daysAgo)->subMinute(),
            'built_at' => now()->subDays($daysAgo),
        ]);
    }
}
