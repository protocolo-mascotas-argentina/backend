<?php

namespace App\Services\Instagram;

use App\Enums\InstagramCollaboratorReason;
use App\Models\Gathering;

/**
 * A gathering that could be invited to share a case, and why.
 */
final readonly class InstagramCollaboratorCandidate
{
    public function __construct(
        public Gathering $gathering,
        public InstagramCollaboratorReason $reason,
        public ?float $distanceKm,
        public float $acceptRate,
        public bool $capped,
    ) {}

    public function label(): string
    {
        return match ($this->reason) {
            InstagramCollaboratorReason::Assigned => 'asignado',
            InstagramCollaboratorReason::Nearby => 'a '.number_format((float) $this->distanceKm, 1, ',', '').' km',
            InstagramCollaboratorReason::Staff => 'fuera de su zona',
        };
    }

    /**
     * @return array{id: int, name: string, handle: string, reason: string, label: string, accept_rate: int, capped: bool}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->gathering->id,
            'name' => $this->gathering->name,
            'handle' => (string) $this->gathering->instagram_handle,
            'reason' => $this->reason->value,
            'label' => $this->label(),
            'accept_rate' => (int) round($this->acceptRate * 100),
            'capped' => $this->capped,
        ];
    }
}
