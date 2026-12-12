<?php

namespace App\Services\Process\Color;

class ColorCompare
{
    /**
     * Calculate perceptual color distance using CIE76 Delta E in CIELAB color space.
     */
    public function colorDistance(?string $color1, ?string $color2): ?float
    {
        if (is_null($color1) || is_null($color2)) {
            return null;
        }

        $lab1 = $this->hexToLab($color1);
        $lab2 = $this->hexToLab($color2);

        if ($lab1 === null || $lab2 === null) {
            return null;
        }

        return sqrt(
            pow($lab2[0] - $lab1[0], 2) +
            pow($lab2[1] - $lab1[1], 2) +
            pow($lab2[2] - $lab1[2], 2)
        );
    }

    /**
     * @return array{0: float, 1: float, 2: float}|null [L, a, b]
     */
    private function hexToLab(string $hex): ?array
    {
        $parsed = sscanf($hex, '#%02x%02x%02x');

        if ($parsed === null || count($parsed) < 3 || $parsed[0] === null || $parsed[1] === null || $parsed[2] === null) {
            return null;
        }

        [$r, $g, $b] = $parsed;

        return $this->rgbToLab($r, $g, $b);
    }

    /**
     * @return array{0: float, 1: float, 2: float} [L, a, b]
     */
    private function rgbToLab(int $r, int $g, int $b): array
    {
        // Normalize RGB to [0, 1]
        $rn = $r / 255;
        $gn = $g / 255;
        $bn = $b / 255;

        // Linearize (inverse sRGB companding)
        $rn = $rn > 0.04045 ? pow(($rn + 0.055) / 1.055, 2.4) : $rn / 12.92;
        $gn = $gn > 0.04045 ? pow(($gn + 0.055) / 1.055, 2.4) : $gn / 12.92;
        $bn = $bn > 0.04045 ? pow(($bn + 0.055) / 1.055, 2.4) : $bn / 12.92;

        // RGB to XYZ (D65 illuminant)
        $x = ($rn * 0.4124564 + $gn * 0.3575761 + $bn * 0.1804375) / 0.95047;
        $y = ($rn * 0.2126729 + $gn * 0.7151522 + $bn * 0.0721750);
        $z = ($rn * 0.0193339 + $gn * 0.1191920 + $bn * 0.9503041) / 1.08883;

        // XYZ to Lab
        $x = $x > 0.008856 ? pow($x, 1 / 3) : (7.787 * $x) + 16 / 116;
        $y = $y > 0.008856 ? pow($y, 1 / 3) : (7.787 * $y) + 16 / 116;
        $z = $z > 0.008856 ? pow($z, 1 / 3) : (7.787 * $z) + 16 / 116;

        return [
            (116 * $y) - 16,  // L
            500 * ($x - $y),   // a
            200 * ($y - $z),   // b
        ];
    }
}
