<?php

namespace App\Services\PetFeatures;

use App\Enums\PetFeatureRegion;
use App\Enums\PetFeatureSide;
use App\Enums\PetPostKind;
use Illuminate\Support\Carbon;

/**
 * What one staff search over señas particulares asks for: the phrases to
 * match and the gates every candidate must pass first.
 */
final class PetFeatureQuery
{
    /**
     * @param  array<int, array{text: string, region: ?PetFeatureRegion, side: ?PetFeatureSide, vector: ?array<int, float>}>  $phrases
     * @param  array<int, PetPostKind>  $kinds
     */
    public function __construct(
        public readonly array $phrases,
        public readonly string $species,
        public readonly array $kinds,
        public readonly ?float $lat = null,
        public readonly ?float $lng = null,
        public readonly ?float $radiusKm = null,
        public readonly ?Carbon $from = null,
        public readonly ?Carbon $until = null,
        public readonly bool $includeClosed = false,
        public readonly ?int $excludePetId = null,
    ) {}

    public function hasArea(): bool
    {
        return $this->lat !== null && $this->lng !== null && $this->radiusKm !== null;
    }
}
