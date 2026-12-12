<?php

namespace App\Services\Instagram;

/**
 * A published post, and why its optional collaborators were left out when
 * Meta refused the post with them.
 */
final readonly class InstagramPublishResult
{
    public function __construct(
        public string $mediaId,
        public ?string $droppedCollaboratorsError = null,
    ) {}
}
