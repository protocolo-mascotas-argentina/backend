<?php

namespace App\Utils\Image;

class ColorFilter
{
    /**
     * The list of white-listed colors
     *
     * @var array
     */
    protected $whitelist;

    /**
     * Color format for input colors
     *
     * @var string
     */
    protected $format = 'hex';

    /**
     * Distance threshold for color similarity
     *
     * @var float
     */
    protected $threshold = 40.0;

    /**
     * Constructor to initialize whitelist colors
     */
    public function __construct(array $whitelist)
    {
        $this->whitelist = $whitelist;
    }

    /**
     * Set the color format
     *
     * @param  string  $format
     * @return $this
     */
    public function format($format)
    {
        $this->format = $format;

        return $this;
    }

    /**
     * Set the similarity threshold
     *
     * @param  float  $threshold
     * @return $this
     */
    public function threshold($threshold)
    {
        $this->threshold = $threshold;

        return $this;
    }

    /**
     * Filters out colors that are not similar to the whitelist
     */
    public function filterColors(array $colors): array
    {
        $filteredColors = [];

        foreach ($this->whitelist as $whiteColor) {
            foreach ($colors as $percentage => $color) {
                if ($this->isSimilar($color, $whiteColor)) {
                    $filteredColors[$color] = $whiteColor;
                }
            }
        }

        return $filteredColors;
    }

    /**
     * Checks if two colors are similar based on the threshold
     */
    protected function isSimilar(string $color1, string $color2): bool
    {
        $rgb1 = $this->hexToRgb($color1);
        $rgb2 = $this->hexToRgb($color2);

        $distance = sqrt(
            pow($rgb1['r'] - $rgb2['r'], 2) +
            pow($rgb1['g'] - $rgb2['g'], 2) +
            pow($rgb1['b'] - $rgb2['b'], 2)
        );

        return $distance <= $this->threshold;
    }

    /**
     * Converts a hex color to an RGB array
     */
    protected function hexToRgb(string $hex): array
    {
        $hex = ltrim($hex, '#');

        return [
            'r' => hexdec(substr($hex, 0, 2)),
            'g' => hexdec(substr($hex, 2, 2)),
            'b' => hexdec(substr($hex, 4, 2)),
        ];
    }
}
