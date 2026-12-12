<?php

namespace App\Services\ReviewList;

use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\ReviewList;
use App\Models\ReviewListEntry;
use App\Models\ReviewListRecipient;
use App\Models\ReviewListResponse;
use App\Models\SeenPet;
use App\Services\Comparison\ComparisonThumbnail;
use App\Services\Media\MediaGate;
use Illuminate\Database\Eloquent\Collection;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Builds the cards every view of a list renders. Only public photos make it
 * here: an email or a guest page can be forwarded anywhere.
 */
class ReviewListPresenter
{
    private const PHOTOS_PER_SIDE = 4;

    public function __construct(
        private readonly ComparisonThumbnail $thumbnail,
        private readonly MediaGate $mediaGate,
    ) {}

    /**
     * Every pair still standing, for the team and the guest view.
     *
     * @return array<int, ReviewListEntryCard>
     */
    public function cards(ReviewList $reviewList): array
    {
        $this->loadEntries($reviewList);

        return $reviewList->entries
            ->filter(fn (ReviewListEntry $entry): bool => $entry->isVisible())
            ->pipe(fn (Collection $entries): Collection => $this->sightingsFirst($entries))
            ->map(fn (ReviewListEntry $entry): ReviewListEntryCard => $this->card($entry))
            ->values()
            ->all();
    }

    /**
     * Only the pairs that involve the recipient's own post, with what they
     * already answered.
     *
     * @return array<int, ReviewListEntryCard>
     */
    public function cardsFor(ReviewListRecipient $recipient): array
    {
        $reviewList = $recipient->reviewList;
        $this->loadEntries($reviewList);

        $post = $recipient->post;

        if ($post === null) {
            return [];
        }

        $responses = ReviewListResponse::query()
            ->where('review_list_recipient_id', $recipient->id)
            ->get()
            ->keyBy('review_list_entry_id');

        return $reviewList->entries
            ->filter(fn (ReviewListEntry $entry): bool => $entry->isVisible() && $entry->involves($post))
            ->pipe(fn (Collection $entries): Collection => $this->sightingsFirst($entries))
            ->map(function (ReviewListEntry $entry) use ($responses): ReviewListEntryCard {
                /** @var ReviewListResponse|null $response */
                $response = $responses->get($entry->id);

                return $this->card($entry, $response);
            })
            ->values()
            ->all();
    }

    /**
     * A sighting goes stale within hours: the animal was not retained and
     * keeps moving, so those pairs lead. The curator's order holds inside
     * each group.
     *
     * @param  Collection<int, ReviewListEntry>  $entries
     * @return Collection<int, ReviewListEntry>
     */
    private function sightingsFirst(Collection $entries): Collection
    {
        [$sightings, $others] = $entries->partition(fn (ReviewListEntry $entry): bool => $entry->isSighting());

        return $sightings->concat($others);
    }

    public function loadEntries(ReviewList $reviewList): void
    {
        if ($reviewList->relationLoaded('entries')) {
            return;
        }

        $reviewList->load(['entries' => function ($query): void {
            ReviewListEntry::withPair($query);
        }]);

        $reviewList->entries->each(fn (ReviewListEntry $entry) => $entry->setRelation('reviewList', $reviewList));
    }

    private function card(ReviewListEntry $entry, ?ReviewListResponse $response = null): ReviewListEntryCard
    {
        $pair = $entry->pairable;
        $lost = $entry->lostPost();
        $counterpart = $entry->counterpartPost();

        return new ReviewListEntryCard(
            entry: $entry,
            reference: $entry->reference(),
            kindLabel: $entry->kindLabel(),
            pictureUrl: $pair === null ? null : $this->thumbnail->url($pair),
            lost: $this->postCard($lost, 'Perdido'),
            counterpart: $this->postCard($counterpart, $entry->counterpartLabel()),
            isOpen: $entry->isOpen(),
            closedLabel: $entry->closedLabel(),
            ownerDismissed: $pair?->owner_dismissed_at !== null,
            decision: $response?->decision,
            contactsSeen: $response?->contacts_seen_at !== null,
            seenAt: $counterpart instanceof SeenPet ? $counterpart->seen_at : null,
        );
    }

    private function postCard(LostPet|FoundPet|SeenPet|null $post, string $side): ReviewListPostCard
    {
        $pet = $post?->petable;

        $date = match (true) {
            $post instanceof LostPet => $post->lost_at,
            $post instanceof FoundPet => $post->found_at,
            $post instanceof SeenPet => $post->seen_at,
            default => null,
        };

        $photoUrls = $pet === null || $pet->hasInvalidPhoto()
            ? []
            : $pet->publicPhotos()
                ->take(self::PHOTOS_PER_SIDE)
                ->map(fn (Media $media): string => $this->mediaGate->url($media, 'optimized'))
                ->values()
                ->all();

        if ($photoUrls === [] && $post !== null && ($legacy = $post->getPictureURL()) !== null) {
            $photoUrls = [$legacy];
        }

        return new ReviewListPostCard(
            side: $side,
            reference: $pet?->reference() ?? '—',
            name: $post?->getAttribute('pet_name') ?: null,
            date: $date?->format('d/m/Y'),
            area: $post?->location?->friendly_area,
            url: $pet === null ? null : route('pet.profile', $pet),
            photoUrls: $photoUrls,
        );
    }
}
