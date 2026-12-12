<?php

namespace App\Services\SocialGroups;

use App\Utils\Enums\Species;

/**
 * The area an operator wants covered by a discovery run: province, optional
 * city and neighborhood, and the species the groups should serve.
 */
class SocialGroupSearchScope
{
    public function __construct(
        public readonly string $state,
        public readonly ?string $city = null,
        public readonly ?string $neighborhood = null,
        public readonly ?Species $species = null,
        public readonly ?string $instructions = null,
    ) {}

    /**
     * Human readable area, from the most specific part to the province.
     */
    public function label(): string
    {
        return collect([$this->neighborhood, $this->city, $this->state])
            ->map(static fn (?string $part): string => trim((string) $part))
            ->filter()
            ->implode(', ');
    }

    /**
     * How wide the search should aim, given the most specific part provided.
     */
    public function granularity(): string
    {
        return match (true) {
            filled($this->neighborhood) => 'barrio',
            filled($this->city) => 'localidad',
            default => 'provincia',
        };
    }

    public function isSpecific(): bool
    {
        return filled($this->neighborhood) || filled($this->city);
    }
}
