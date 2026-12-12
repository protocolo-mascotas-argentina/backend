<?php

namespace Database\Seeders;

use App\Enums\CalcoAdhesive;
use App\Enums\CalcoCut;
use App\Enums\CalcoLamination;
use App\Enums\CalcoMaterial;
use App\Enums\CalcoOrientation;
use App\Enums\CalcoShape;
use App\Models\CalcoModel;
use Illuminate\Database\Seeder;

/**
 * The ficha técnica of each printable calco. Masters are not seeded: load
 * them with app:import-calco-master or the admin upload.
 */
class CalcoModelsSeeder extends Seeder
{
    public function run(): void
    {
        CalcoModel::query()->updateOrCreate(['slug' => 'circular-101'], [
            'name' => 'Calco circular',
            'description' => 'La calco clásica de Misión Mascota para vidrieras de veterinarias, petshops y comercios, y para autos.',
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
            'notes' => 'Fondo blanco: es el blanco del vinilo. Conservar el diseño sin modificaciones ni agregados.',
            'sort_order' => 1,
        ]);
    }
}
