<?php

namespace App\Services\ReviewList;

use App\Enums\ReviewListDecision;
use App\Models\ReviewListEntry;
use Illuminate\Support\Carbon;

/**
 * A pair ready to render, the same way in the email, the recipient's page and
 * the guest view.
 */
class ReviewListEntryCard
{
    public function __construct(
        public readonly ReviewListEntry $entry,
        public readonly string $reference,
        public readonly string $kindLabel,
        public readonly ?string $pictureUrl,
        public readonly ReviewListPostCard $lost,
        public readonly ReviewListPostCard $counterpart,
        public readonly bool $isOpen,
        public readonly ?string $closedLabel,
        public readonly bool $ownerDismissed,
        public readonly ?ReviewListDecision $decision = null,
        public readonly bool $contactsSeen = false,
        public readonly ?Carbon $seenAt = null,
    ) {}

    /**
     * How long ago a sighting happened: the one detail of a sighting that is
     * never hidden, because a pet nobody kept keeps moving.
     */
    public function seenAgo(): ?string
    {
        return $this->seenAt?->diffForHumans();
    }
}
