<?php

namespace App\Services;

/**
 * Translates color labels between Huellar API English identifiers,
 * hex codes stored on Pet models, and Spanish display names from config.
 *
 * Huellar English labels come from the API contract:
 *   coat_colors: black, white, cream, fawn, gold, light_brown, dark_brown, brown, gray, silver, orange, merle
 *   eyes_color (dog): deep_brown, amber, hazel, grey, olive_green, sky_blue
 *   eyes_color (cat): yellow, orange, copper, green, cyan, light_blue, blue, slate_blue, brown, silver, black
 *   collar_color: black, white, brown, beige, gray, red, blue, green, yellow, orange, pink, purple
 */
class ColorTranslatorService
{
    /** @var array<string, string> */
    private const COAT_COLOR_MAP = [
        'black' => '#000000',
        'white' => '#FFFFFF',
        'cream' => '#FFFDD0',
        'fawn' => '#E5AA70',
        'gold' => '#FFD700',
        'light_brown' => '#B5651D',
        'dark_brown' => '#654321',
        'brown' => '#A52A2A',
        'gray' => '#808080',
        'silver' => '#C0C0C0',
        'orange' => '#FFA500',
        'merle' => '#8099B2',
    ];

    /** @var array<string, string> */
    private const DOG_EYES_COLOR_MAP = [
        'deep_brown' => '#5A3C28',
        'amber' => '#C58E55',
        'hazel' => '#997C57',
        'grey' => '#81878B',
        'olive_green' => '#6B8E23',
        'sky_blue' => '#6495ED',
    ];

    /** @var array<string, string> */
    private const CAT_EYES_COLOR_MAP = [
        'yellow' => '#FFD700',
        'orange' => '#FFA500',
        'copper' => '#B87333',
        'green' => '#4FC751',
        'cyan' => '#00FFFF',
        'light_blue' => '#6495ED',
        'blue' => '#0000FF',
        'slate_blue' => '#6A5ACD',
        'brown' => '#5A3C28',
        'silver' => '#C0C0C0',
        'black' => '#000000',
    ];

    /** @var array<string, string> */
    private const COLLAR_COLOR_MAP = [
        'black' => '#000000',
        'white' => '#FFFFFF',
        'brown' => '#654321',
        'beige' => '#E5AA70',
        'gray' => '#808080',
        'red' => '#FF0000',
        'blue' => '#0000FF',
        'green' => '#00FF00',
        'yellow' => '#FFFF00',
        'orange' => '#FFA500',
        'pink' => '#FFC0CB',
        'purple' => '#800080',
    ];

    /**
     * Convert a Huellar coat color English label to a hex code.
     */
    public function coatColorToHex(string $englishLabel): ?string
    {
        return self::COAT_COLOR_MAP[strtolower($englishLabel)] ?? null;
    }

    /**
     * Convert a Huellar eyes_color English label to a hex code.
     * Species is 'D' for dog, 'C' for cat (matches Species enum values).
     */
    public function eyesColorToHex(string $englishLabel, string $species = 'D'): ?string
    {
        $map = $species === 'C' ? self::CAT_EYES_COLOR_MAP : self::DOG_EYES_COLOR_MAP;

        return $map[strtolower($englishLabel)] ?? null;
    }

    /**
     * Convert a Huellar collar_color English label to a hex code.
     */
    public function collarColorToHex(string $englishLabel): ?string
    {
        return self::COLLAR_COLOR_MAP[strtolower($englishLabel)] ?? null;
    }

    /**
     * Convert a hex code to a Spanish display name using the application palette.
     * Returns null if the hex code is not found in the config.
     */
    public function hexToSpanish(string $hex): ?string
    {
        $labels = config('biz.color_labels', []);
        $normalized = strtoupper($hex);

        return $labels[$normalized] ?? null;
    }

    /**
     * Convert a Huellar coat color English label directly to a Spanish name.
     */
    public function coatColorToSpanish(string $englishLabel): ?string
    {
        $hex = $this->coatColorToHex($englishLabel);

        return $hex ? $this->hexToSpanish($hex) : null;
    }

    /**
     * Convert a Huellar eyes_color English label directly to a Spanish name.
     */
    public function eyesColorToSpanish(string $englishLabel, string $species = 'D'): ?string
    {
        $hex = $this->eyesColorToHex($englishLabel, $species);

        return $hex ? $this->hexToSpanish($hex) : null;
    }

    /**
     * Convert a Huellar collar_color English label directly to a Spanish name.
     */
    public function collarColorToSpanish(string $englishLabel): ?string
    {
        $hex = $this->collarColorToHex($englishLabel);

        return $hex ? $this->hexToSpanish($hex) : null;
    }
}
