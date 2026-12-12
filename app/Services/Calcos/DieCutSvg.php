<?php

namespace App\Services\Calcos;

use App\Enums\CalcoShape;
use App\Models\CalcoModel;

/**
 * Draws the cut line a print shop loads into its plotter, on a canvas the
 * same size as the master (cut line plus bleed) so both files line up when
 * placed at the origin. The path is a magenta hairline named CutContour, the
 * spot colour name cutting RIPs pick up as the blade path.
 */
class DieCutSvg
{
    private const STROKE_MM = 0.25;

    /**
     * The SVG for the model's outline, or null for a custom contour, which
     * can't be drawn from measures alone.
     */
    public function build(CalcoModel $model): ?string
    {
        $outline = $this->outline($model);

        if ($outline === null) {
            return null;
        }

        $width = $this->number($model->canvasWidthMm());
        $height = $this->number($model->canvasHeightMm());

        return <<<SVG
            <?xml version="1.0" encoding="UTF-8"?>
            <svg xmlns="http://www.w3.org/2000/svg" width="{$width}mm" height="{$height}mm" viewBox="0 0 {$width} {$height}">
              <title>Troquel {$this->escape($model->name)}</title>
              <g id="CutContour" fill="none" stroke="#FF00FF" stroke-width="{$this->number(self::STROKE_MM)}">
                {$outline}
              </g>
            </svg>

            SVG;
    }

    private function outline(CalcoModel $model): ?string
    {
        $bleed = $model->bleed_mm;
        $centerX = $this->number($model->canvasWidthMm() / 2);
        $centerY = $this->number($model->canvasHeightMm() / 2);

        return match ($model->shape) {
            CalcoShape::Circle => $model->width_mm === $model->height_mm
                ? sprintf('<circle cx="%s" cy="%s" r="%s"/>', $centerX, $centerY, $this->number($model->width_mm / 2))
                : sprintf('<ellipse cx="%s" cy="%s" rx="%s" ry="%s"/>', $centerX, $centerY, $this->number($model->width_mm / 2), $this->number($model->height_mm / 2)),
            CalcoShape::Rectangle, CalcoShape::RoundedRectangle => sprintf(
                '<rect x="%s" y="%s" width="%s" height="%s" rx="%s"/>',
                $this->number($bleed),
                $this->number($bleed),
                $this->number($model->width_mm),
                $this->number($model->height_mm),
                $this->number($model->shape === CalcoShape::RoundedRectangle ? (float) $model->corner_radius_mm : 0),
            ),
            CalcoShape::Contour => null,
        };
    }

    private function number(float $value): string
    {
        return rtrim(rtrim(number_format($value, 3, '.', ''), '0'), '.');
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
