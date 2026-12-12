<?php

namespace App\Services\MatchingShowcase;

use App\Enums\PetPostKind;
use App\Models\FoundPet;
use App\Models\SeenPet;
use Illuminate\Support\Carbon;

/**
 * One found or seen post travelling through the showcase funnel. `out` is the
 * stage that discarded it, or null while it is still a candidate.
 */
class ShowcaseCandidate
{
    public ?string $out = null;

    /**
     * The engine's raw score, which the comparison threshold gates.
     */
    public ?int $traitScore = null;

    /**
     * The match percentage people see.
     */
    public ?int $traitMatch = null;

    public bool $traitComputed = false;

    /**
     * How alike the photos look by stored vectors alone, before any filter.
     */
    public ?float $lookScore = null;

    public ?float $photoScore = null;

    public ?int $comparisonId = null;

    public ?float $distanceKm = null;

    public function __construct(
        public readonly PetPostKind $kind,
        public readonly FoundPet|SeenPet $post,
    ) {}

    public function ref(): string
    {
        return $this->kind->value.':'.$this->post->getKey();
    }

    public function occurredAt(): ?Carbon
    {
        return $this->post->getAttribute($this->kind->dateColumn());
    }

    public function survives(): bool
    {
        return $this->out === null;
    }
}
