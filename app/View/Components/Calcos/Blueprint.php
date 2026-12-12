<?php

namespace App\View\Components\Calcos;

use App\Enums\CalcoShape;
use App\Models\CalcoModel;
use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * The technical drawing of a calco: the master canvas with its bleed, the cut
 * line, the safe zone and dimension lines, drawn in millimetres so the SVG
 * user unit is the real unit. All geometry is worked out here; the view only
 * places it.
 */
class Blueprint extends Component
{
    /**
     * Room around the canvas for dimension lines and labels, in mm.
     */
    private const MARGIN_MM = 26;

    public string $id;

    public string $viewBox;

    public bool $isCircle;

    public bool $isRounded;

    public bool $hasHeightDimension;

    /** @var array{x: float, y: float, width: float, height: float} */
    public array $canvas;

    /** @var array{x: float, y: float, width: float, height: float, rx: float, cx: float, cy: float} */
    public array $trim;

    /** @var array{x: float, y: float, width: float, height: float, rx: float} */
    public array $safe;

    /** @var array{y: float, x1: float, x2: float, extensionFromY: float, label: string} */
    public array $widthDimension;

    /** @var array{y: float, x1: float, x2: float, label: string} */
    public array $canvasDimension;

    /** @var array{x: float, y1: float, y2: float, extensionFromX: float, label: string} */
    public array $heightDimension;

    /** @var array<int, array{x1: float, y1: float, x2: float, y2: float}> */
    public array $cropMarks;

    /** @var array{x: float, y: float, labelX: float, labelY: float, label: string} */
    public array $bleedCallout;

    /** @var array{x: float, y: float, labelX: float, labelY: float, label: string} */
    public array $safeCallout;

    /** @var array{x: float, y: float, labelX: float, labelY: float, label: string}|null */
    public ?array $radiusCallout;

    public function __construct(public CalcoModel $model, public ?string $previewUrl = null)
    {
        $margin = self::MARGIN_MM;
        $bleed = $model->bleed_mm;
        $inset = $bleed + $model->safe_zone_mm;
        $canvasWidth = $model->canvasWidthMm();
        $canvasHeight = $model->canvasHeightMm();

        $this->id = 'calco-'.$model->getKey();
        $this->isCircle = $model->shape === CalcoShape::Circle;
        $this->isRounded = $model->shape === CalcoShape::RoundedRectangle;
        $this->hasHeightDimension = ! $this->isCircle || $model->width_mm !== $model->height_mm;
        $this->viewBox = sprintf('0 0 %s %s', $this->round($canvasWidth + 2 * $margin), $this->round($canvasHeight + 2 * $margin));

        $this->canvas = ['x' => $margin, 'y' => $margin, 'width' => $canvasWidth, 'height' => $canvasHeight];

        $radius = $this->isRounded ? (float) $model->corner_radius_mm : 0.0;
        $this->trim = [
            'x' => $margin + $bleed,
            'y' => $margin + $bleed,
            'width' => $model->width_mm,
            'height' => $model->height_mm,
            'rx' => $radius,
            'cx' => $margin + $canvasWidth / 2,
            'cy' => $margin + $canvasHeight / 2,
        ];
        $this->safe = [
            'x' => $margin + $inset,
            'y' => $margin + $inset,
            'width' => $model->width_mm - 2 * $model->safe_zone_mm,
            'height' => $model->height_mm - 2 * $model->safe_zone_mm,
            'rx' => max(0.0, $radius - $model->safe_zone_mm),
        ];

        $this->widthDimension = [
            'y' => $margin + $canvasHeight + 12,
            'x1' => $this->trim['x'],
            'x2' => $this->trim['x'] + $model->width_mm,
            'extensionFromY' => $this->isCircle ? $this->trim['cy'] : $this->trim['y'] + $model->height_mm,
            'label' => ($this->isCircle && ! $this->hasHeightDimension ? 'Ø ' : '').CalcoModel::formatMm($model->width_mm).' mm',
        ];
        $this->canvasDimension = [
            'y' => $margin - 10,
            'x1' => $margin,
            'x2' => $margin + $canvasWidth,
            'label' => CalcoModel::formatMm($canvasWidth).' mm con sangrado',
        ];
        $this->heightDimension = [
            'x' => $margin + $canvasWidth + 12,
            'y1' => $this->trim['y'],
            'y2' => $this->trim['y'] + $model->height_mm,
            'extensionFromX' => $this->isCircle ? $this->trim['cx'] : $this->trim['x'] + $model->width_mm,
            'label' => CalcoModel::formatMm($model->height_mm).' mm',
        ];

        $this->cropMarks = $this->cropMarks($margin, $canvasWidth, $canvasHeight);

        $this->bleedCallout = [
            'x' => $margin + $bleed / 2,
            'y' => $margin + $canvasHeight * 0.82,
            'labelX' => 3,
            'labelY' => $margin + $canvasHeight + 4,
            'label' => 'Sangrado '.CalcoModel::formatMm($bleed).' mm',
        ];
        $this->safeCallout = [
            'x' => $margin + $inset,
            'y' => $this->trim['cy'],
            'labelX' => 3,
            'labelY' => $this->trim['cy'] - 8,
            'label' => 'Zona segura '.CalcoModel::formatMm($model->safe_zone_mm).' mm',
        ];
        $this->radiusCallout = $this->isRounded ? [
            'x' => $this->trim['x'] + $radius * 0.3,
            'y' => $this->trim['y'] + $radius * 0.3,
            'labelX' => $this->trim['x'] + 8,
            'labelY' => $this->trim['y'] + 14,
            'label' => 'R '.CalcoModel::formatMm($radius).' mm',
        ] : null;
    }

    public function render(): View
    {
        return view('components.calcos.blueprint');
    }

    /**
     * Short ticks just outside each corner of the canvas, the way a printed
     * sheet marks where to trim.
     *
     * @return array<int, array{x1: float, y1: float, x2: float, y2: float}>
     */
    private function cropMarks(float $margin, float $width, float $height): array
    {
        $gap = 2;
        $length = 6;
        $marks = [];

        foreach ([[$margin, $margin, -1, -1], [$margin + $width, $margin, 1, -1], [$margin, $margin + $height, -1, 1], [$margin + $width, $margin + $height, 1, 1]] as [$x, $y, $dx, $dy]) {
            $marks[] = ['x1' => $x + $dx * $gap, 'y1' => $y, 'x2' => $x + $dx * ($gap + $length), 'y2' => $y];
            $marks[] = ['x1' => $x, 'y1' => $y + $dy * $gap, 'x2' => $x, 'y2' => $y + $dy * ($gap + $length)];
        }

        return $marks;
    }

    private function round(float $value): string
    {
        return rtrim(rtrim(number_format($value, 3, '.', ''), '0'), '.');
    }
}
