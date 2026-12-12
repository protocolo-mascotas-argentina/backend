<?php

namespace App\Services\Inbox;

use App\Models\Conversation;
use Carbon\CarbonInterface;

/**
 * One row of a thread list, already resolved for whoever is looking at it.
 */
class ThreadSummary
{
    public function __construct(
        public readonly Conversation $conversation,
        public readonly string $title,
        public readonly ?string $context,
        public readonly ?string $thumbnail,
        public readonly ?string $snippet,
        public readonly ?CarbonInterface $lastAt,
        public readonly bool $unread,
        public readonly bool $archived,
        public readonly string $url,
    ) {}
}
