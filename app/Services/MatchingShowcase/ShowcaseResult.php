<?php

namespace App\Services\MatchingShowcase;

/**
 * What a build produced: the frozen snapshot for the page, what staff should
 * know about it, and every media and post it shows so they can be watched.
 */
class ShowcaseResult
{
    /**
     * @param  array<string, mixed>  $snapshot
     * @param  array<int, string>  $warnings
     * @param  array<int, int>  $mediaIds
     * @param  array<int, string>  $postRefs
     */
    public function __construct(
        public readonly array $snapshot,
        public readonly array $warnings,
        public readonly array $mediaIds,
        public readonly array $postRefs,
        public readonly int $photoPairsScored,
    ) {}

    public function isPublishable(): bool
    {
        return (bool) $this->snapshot['publishable'];
    }
}
