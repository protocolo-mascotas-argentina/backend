<?php

namespace App\Services\Instagram;

use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\SeenPet;

/**
 * One case on the admin's suggestion list.
 */
final class InstagramSuggestion
{
    /**
     * @param  list<string>  $notes
     */
    public function __construct(
        public readonly LostPet|FoundPet|SeenPet $post,
        public readonly int $score,
        public readonly array $notes,
        public readonly int $photos,
    ) {}
}
