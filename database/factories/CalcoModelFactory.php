<?php

namespace Database\Factories;

use App\Enums\CalcoAdhesive;
use App\Enums\CalcoCut;
use App\Enums\CalcoLamination;
use App\Enums\CalcoMaterial;
use App\Enums\CalcoOrientation;
use App\Enums\CalcoShape;
use App\Models\CalcoModel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CalcoModel>
 */
class CalcoModelFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'slug' => fake()->unique()->slug(2),
            'name' => 'Calco '.fake()->word(),
            'description' => fake()->sentence(),
            'shape' => CalcoShape::Circle,
            'width_mm' => 101.6,
            'height_mm' => 101.6,
            'corner_radius_mm' => null,
            'bleed_mm' => 3,
            'safe_zone_mm' => 3,
            'material' => CalcoMaterial::WhiteVinyl,
            'adhesive' => CalcoAdhesive::Permanent,
            'lamination' => CalcoLamination::Matte,
            'cut' => CalcoCut::KissCut,
            'orientation' => CalcoOrientation::Normal,
            'color_profile' => 'sRGB',
            'min_dpi' => 300,
            'notes' => null,
            'sort_order' => 0,
            'published_at' => null,
        ];
    }

    public function roundedRectangle(float $widthMm = 150, float $heightMm = 50, float $radiusMm = 5): static
    {
        return $this->state(fn (): array => [
            'shape' => CalcoShape::RoundedRectangle,
            'width_mm' => $widthMm,
            'height_mm' => $heightMm,
            'corner_radius_mm' => $radiusMm,
        ]);
    }

    public function published(): static
    {
        return $this->state(fn (): array => ['published_at' => now()]);
    }
}
