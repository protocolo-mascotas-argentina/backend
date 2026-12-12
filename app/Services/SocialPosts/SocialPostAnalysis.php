<?php

namespace App\Services\SocialPosts;

use App\Models\PhotoLookup;
use App\Models\QuickSearch;

/**
 * The outcome of analysing a social media post: the Buscador search and the
 * photo search that ran, or why each one did not.
 */
final readonly class SocialPostAnalysis
{
    /**
     * @param  array{reason: string, message: string, url?: string}|null  $quickSearchSkipped
     * @param  array{reason: string, message: string, url?: string}|null  $photoLookupSkipped
     */
    public function __construct(
        public ?string $resolvedBy = null,
        public ?QuickSearch $quickSearch = null,
        public ?array $quickSearchSkipped = null,
        public ?PhotoLookup $photoLookup = null,
        public ?array $photoLookupSkipped = null,
    ) {}

    /**
     * Stopped because the post says the case is over, before charging anything.
     */
    public function stoppedAsResolved(): bool
    {
        return $this->resolvedBy !== null && $this->quickSearch === null && $this->photoLookup === null
            && $this->quickSearchSkipped === null && $this->photoLookupSkipped === null;
    }
}
