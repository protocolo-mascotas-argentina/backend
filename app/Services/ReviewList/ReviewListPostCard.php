<?php

namespace App\Services\ReviewList;

/**
 * One side of a pair as a family or a stranger gets to see it: public photos
 * and the area, never the exact address.
 */
class ReviewListPostCard
{
    /**
     * @param  array<int, string>  $photoUrls
     */
    public function __construct(
        public readonly string $side,
        public readonly string $reference,
        public readonly ?string $name,
        public readonly ?string $date,
        public readonly ?string $area,
        public readonly ?string $url,
        public readonly array $photoUrls,
    ) {}

    public function coverUrl(): ?string
    {
        return $this->photoUrls[0] ?? null;
    }
}
