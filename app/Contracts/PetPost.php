<?php

namespace App\Contracts;

use App\Enums\PetPostKind;
use App\Traits\IsPetPost;
use Illuminate\Support\Carbon;

/**
 * A published pet case: a lost post, a found post or a sighting. The three live
 * in separate tables with separate date columns, so anything handling a mixed
 * list — maps, widgets, feeds, posters, SEO, reports — used to branch on
 * `lost_at` / `found_at` / `seen_at` and re-derive the same photo fallbacks.
 *
 * A caller only needs {@see self::kind()} and {@see self::occurredAt()}; the
 * column name is available for query builders that must sort or filter in SQL.
 * Implemented by {@see IsPetPost}.
 */
interface PetPost
{
    /**
     * Which of the three kinds this post is.
     */
    public function kind(): PetPostKind;

    /**
     * The column holding the date the event happened. For query builders.
     */
    public function occurredAtColumn(): string;

    /**
     * When the pet went missing, was picked up, or was spotted.
     */
    public function occurredAt(): ?Carbon;

    /**
     * Image that represents the post publicly, honouring media visibility and
     * falling back to legacy `/storage/uploads/` files. Null when there is none.
     */
    public function getPictureURL(): ?string;

    public function getThumbnailURL(): ?string;

    /**
     * Every publicly visible photo, largest first, falling back to the single
     * legacy picture.
     *
     * @return array<int, string>
     */
    public function getGalleryURLs(string $conversion = ''): array;

    /**
     * Whether the reporter's contact details may be shown to the current viewer.
     */
    public function shouldDisplayContactInfo(): bool;

    public function getPrivacyLevel(): int;

    public function getPostTitle(): string;

    public function getPostDescription(): string;

    public function getStory(): string;
}
