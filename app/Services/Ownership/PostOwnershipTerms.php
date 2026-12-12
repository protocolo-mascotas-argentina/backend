<?php

namespace App\Services\Ownership;

/**
 * What the team decided when handing a post to another account.
 */
final readonly class PostOwnershipTerms
{
    public function __construct(
        public string $reason,
        public bool $keepPreviousHolder = true,
        public bool $useRecipientContact = false,
        public bool $ignoreLostPostLimit = false,
    ) {}
}
