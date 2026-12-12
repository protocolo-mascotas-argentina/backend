<?php

namespace Database\Seeders;

use App\Ads\Models\Placement;
use Illuminate\Database\Seeder;

class PlacementSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $placements = [
            [
                'slug' => 'landing_top',
                'description' => 'Widget de sponsors en la página principal',
            ],
            [
                'slug' => 'sidebar',
                'description' => 'Banner lateral en páginas internas',
            ],
            [
                'slug' => 'search-results',
                'description' => 'Banner en resultados de búsqueda',
            ],
        ];

        foreach ($placements as $placement) {
            Placement::firstOrCreate(
                ['slug' => $placement['slug']],
                ['description' => $placement['description']]
            );
        }
    }
}
