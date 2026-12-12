<?php

namespace Database\Factories;

use App\Models\CalcoPackage;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Package rows without a ZIP behind them; tests that need the file build it
 * through GenerateCalcoPackage.
 *
 * @extends Factory<CalcoPackage>
 */
class CalcoPackageFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'holder_label' => 'A. V., Mar del Plata',
            'path' => null,
            'sha256' => hash('sha256', fake()->uuid()),
            'bytes' => 1024,
            'terms_version' => CalcoPackage::TERMS_VERSION,
            'terms_ip' => '127.0.0.1',
            'expires_at' => now()->addDays(7),
        ];
    }
}
