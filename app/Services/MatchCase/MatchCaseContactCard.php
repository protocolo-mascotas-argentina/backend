<?php

namespace App\Services\MatchCase;

/**
 * One side's contact details as the other side gets to see them.
 */
class MatchCaseContactCard
{
    public function __construct(
        public readonly string $name,
        public readonly ?string $mobile = null,
        public readonly ?string $email = null,
        public readonly ?string $whatsappUrl = null,
    ) {}

    public function isReachable(): bool
    {
        return $this->mobile !== null || $this->email !== null;
    }
}
