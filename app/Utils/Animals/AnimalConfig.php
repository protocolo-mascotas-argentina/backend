<?php

namespace App\Utils\Animals;

use App\Utils\Enums\Species;
use Illuminate\Support\Arr;

class AnimalConfig
{
    /**
     * Get the configuration for a specific species.
     *
     * @param  mixed  $default
     * @return mixed
     */
    public function get(string $animal, ?string $key = null, $default = null)
    {
        // Get the full configuration for the species
        $animalConfig = config("animals.{$animal}", []);

        // Merge the specific species config with the default config
        $defaultConfig = config('animals.default', []);
        $mergedConfig = $this->mergeAndDeduplicate($defaultConfig, $animalConfig);

        // If no specific key is requested, return the merged config
        if (is_null($key)) {
            return $mergedConfig;
        }

        // Return the requested key, using Arr::get to support dot notation
        return Arr::get($mergedConfig, $key, $default);
    }

    /**
     * Get a specific config value, with a fallback to default if not set for the species.
     *
     * @param  mixed  $default
     * @return mixed
     */
    public function getValue(string $animal, string $key, $default = null)
    {
        return $this->get($animal, $key, $default);
    }

    /**
     * Get the combined configuration for all species merged into one array with unique values.
     *
     * @param  mixed  $default
     */
    public function getCombinedConfig(?string $key = null, $default = null): array
    {
        $combinedConfig = config('animals.default', []);

        // Iterate over all defined species and merge their config with the combined config
        foreach (Species::cases() as $species) {
            $speciesKey = $this->getAnimalKey($species);
            $speciesConfig = config("animals.{$speciesKey}", []);
            $combinedConfig = $this->mergeAndDeduplicate($combinedConfig, $speciesConfig);
        }

        // If a specific key is requested, retrieve it from the merged configuration
        if ($key !== null) {
            return Arr::get($combinedConfig, $key, $default);
        }

        return $combinedConfig;
    }

    /**
     * Merge two configurations and remove duplicate values, working recursively.
     */
    protected function mergeAndDeduplicate(array $array1, array $array2): array
    {
        $merged = array_merge_recursive($array1, $array2);

        // Deduplicate values in merged arrays recursively
        foreach ($merged as $key => &$value) {
            if (is_array($value)) {
                $value = array_map('unserialize', array_unique(array_map('serialize', $value)));

                // Recursively handle nested arrays
                if ($this->isAssoc($value)) {
                    $value = $this->mergeAndDeduplicate($array1[$key] ?? [], $array2[$key] ?? []);
                }
            }
        }

        return $merged;
    }

    /**
     * Determine if an array is associative.
     */
    protected function isAssoc(array $array): bool
    {
        return array_keys($array) !== range(0, count($array) - 1);
    }

    /**
     * Convert Species enum to the corresponding config key.
     */
    protected function getAnimalKey(Species $species): string
    {
        return match ($species) {
            Species::CAT => 'cats',
            Species::DOG => 'dogs',
            default => 'default',
        };
    }
}
