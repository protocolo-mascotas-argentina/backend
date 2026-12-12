<?php

namespace App\View\Components\Calcos;

use App\Enums\CalcoCut;
use App\Enums\CalcoLamination;
use App\Enums\CalcoMaterial;
use App\Models\CalcoModel;
use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * The acabado de impresión as physical swatches: every option of material,
 * lamination and cut, with the one the ficha asks for marked, so the choice
 * reads at a glance next to the alternatives a print shop may offer.
 */
class FinishSwatches extends Component
{
    /**
     * @var array<int, array{title: string, options: array<int, array{label: string, selected: bool, texture: string}>}>
     */
    public array $groups;

    public function __construct(public CalcoModel $model)
    {
        $this->groups = [
            [
                'title' => 'Material',
                'options' => array_map(fn (CalcoMaterial $material): array => [
                    'label' => $material->label(),
                    'selected' => $material === $model->material,
                    'texture' => match ($material) {
                        CalcoMaterial::WhiteVinyl => 'bg-white',
                        CalcoMaterial::ClearVinyl => 'bg-[conic-gradient(#e5e7eb_25%,#fff_0_50%,#e5e7eb_0_75%,#fff_0)] bg-[length:10px_10px]',
                        CalcoMaterial::PerforatedVinyl => 'bg-[radial-gradient(#9ca3af_1.2px,#fff_1.4px)] bg-[length:6px_6px]',
                        CalcoMaterial::Paper => 'bg-amber-50',
                    },
                ], CalcoMaterial::cases()),
            ],
            [
                'title' => 'Acabado',
                'options' => array_map(fn (CalcoLamination $lamination): array => [
                    'label' => $lamination->label(),
                    'selected' => $lamination === $model->lamination,
                    'texture' => match ($lamination) {
                        CalcoLamination::Matte => 'bg-gradient-to-br from-gray-200 to-gray-300',
                        CalcoLamination::Gloss => 'bg-[linear-gradient(135deg,#f9fafb_0%,#d1d5db_45%,#ffffff_50%,#9ca3af_100%)]',
                        CalcoLamination::None => 'bg-white',
                    },
                ], CalcoLamination::cases()),
            ],
            [
                'title' => 'Corte',
                'options' => array_map(fn (CalcoCut $cut): array => [
                    'label' => $cut->label(),
                    'selected' => $cut === $model->cut,
                    'texture' => match ($cut) {
                        CalcoCut::KissCut => 'bg-white [box-shadow:inset_0_0_0_6px_#e5e7eb]',
                        CalcoCut::ThroughCut => 'bg-white',
                    },
                ], CalcoCut::cases()),
            ],
        ];
    }

    public function render(): View
    {
        return view('components.calcos.finish-swatches');
    }
}
