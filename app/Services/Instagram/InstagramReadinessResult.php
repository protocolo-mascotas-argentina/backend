<?php

namespace App\Services\Instagram;

use App\Enums\InstagramPostStatus;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\SeenPet;
use Illuminate\Support\Carbon;

/**
 * One case judged by {@see InstagramReadiness}: ready or not, why, and how it
 * ranks among the ready ones.
 */
final class InstagramReadinessResult
{
    /**
     * Rows that settle a case for suggestions: out, on its way, scheduled or
     * set aside by staff. A failed or skipped attempt does not count.
     */
    public const SETTLED_STATUSES = [
        InstagramPostStatus::Scheduled,
        InstagramPostStatus::Pending,
        InstagramPostStatus::Published,
        InstagramPostStatus::Dismissed,
    ];

    /**
     * @param  list<string>  $problems  what stops the case from being suggested
     * @param  list<string>  $notes  short remarks for the admin, good or bad
     */
    public function __construct(
        public readonly LostPet|FoundPet|SeenPet $post,
        public readonly bool $ready,
        public readonly int $score,
        public readonly array $problems,
        public readonly array $notes,
        public readonly int $photos,
        public readonly ?Carbon $lastSignOfLife,
    ) {}
}
