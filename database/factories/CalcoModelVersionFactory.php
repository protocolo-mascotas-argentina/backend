<?php

namespace Database\Factories;

use App\Models\CalcoModel;
use App\Models\CalcoModelVersion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Version rows without a file behind them; tests that need the bytes store
 * a real PNG through StoreCalcoMasterVersion.
 *
 * @extends Factory<CalcoModelVersion>
 */
class CalcoModelVersionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'calco_model_id' => CalcoModel::factory(),
            'number' => 1,
            'path' => 'calcos/test/v1/calco.png',
            'sha256' => hash('sha256', fake()->uuid()),
            'width_px' => 1563,
            'height_px' => 1563,
            'bytes' => 263503,
            'die_cut_path' => null,
            'die_cut_sha256' => null,
            'uploaded_by' => null,
        ];
    }
}
