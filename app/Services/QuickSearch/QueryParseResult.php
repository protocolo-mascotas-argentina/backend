<?php

namespace App\Services\QuickSearch;

/**
 * The outcome of reading a search text: what was understood, and how. A
 * cached parse cost nothing; a fallback parse means the model was unavailable
 * and only keywords were read. Neither counts against the daily allowance.
 */
final class QueryParseResult
{
    public function __construct(
        public readonly ParsedQuery $parsed,
        public readonly bool $fromCache,
        public readonly bool $fallback,
    ) {}

    public function isCharged(): bool
    {
        return ! $this->fromCache && ! $this->fallback;
    }
}
