<?php

namespace App\Services\ReviewList;

use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\PetComparison;
use App\Models\PetSightseeing;
use App\Models\ReviewList;
use App\Models\ReviewListEntry;
use App\Models\SeenPet;
use App\Models\User;
use App\Utils\Enums\PostStatus;
use Illuminate\Support\Collection;

/**
 * Everything a curator does to build a list: open it, drop pairs in, take
 * them out, and see which other pairs of the focus pet are worth adding.
 */
class ReviewListComposer
{
    /**
     * @param  array{title: string, public_note?: ?string, internal_note?: ?string, focus_pet_id?: ?int, expiry_days?: ?int}  $attributes
     */
    public function create(array $attributes, User $curator): ReviewList
    {
        $reviewList = ReviewList::create([
            'title' => $attributes['title'],
            'public_note' => $attributes['public_note'] ?? null,
            'internal_note' => $attributes['internal_note'] ?? null,
            'focus_pet_id' => $attributes['focus_pet_id'] ?? null,
            'created_by_user_id' => $curator->id,
            'expires_at' => now()->addDays($this->expiryDays($attributes['expiry_days'] ?? null)),
        ]);

        activity()
            ->causedBy($curator)
            ->performedOn($reviewList)
            ->withProperties(['type' => 'info'])
            ->log('creó una lista de revisión');

        return $reviewList;
    }

    /**
     * Adds the pair unless it is already on the list; either way the entry
     * that holds it comes back.
     */
    public function add(ReviewList $reviewList, PetComparison|PetSightseeing $pair, ?User $curator, ?string $note = null): ReviewListEntry
    {
        $entry = $reviewList->entries()
            ->where('pairable_type', $pair->getMorphClass())
            ->where('pairable_id', $pair->getKey())
            ->first();

        if ($entry instanceof ReviewListEntry) {
            return $entry;
        }

        return $reviewList->entries()->create([
            'pairable_type' => $pair->getMorphClass(),
            'pairable_id' => $pair->getKey(),
            'position' => (int) $reviewList->entries()->max('position') + 1,
            'note' => $note,
            'added_by_user_id' => $curator?->id,
            'snapshot_match' => $pair->match,
            'snapshot_distance' => $pair->distance,
            'snapshot_days' => $this->daysApart($pair),
        ]);
    }

    public function remove(ReviewListEntry $entry): void
    {
        $entry->delete();
    }

    /**
     * Days between the loss and the moment the other side met the animal.
     */
    public function daysApart(PetComparison|PetSightseeing $pair): ?int
    {
        $pair->loadMissing($pair instanceof PetComparison ? ['lostPet', 'foundPet'] : ['lostPet', 'seenPet']);

        $lostAt = $pair->lostPet?->lost_at;
        $metAt = $pair instanceof PetComparison ? $pair->foundPet?->found_at : $pair->seenPet?->seen_at;

        if ($lostAt === null || $metAt === null) {
            return null;
        }

        return (int) $lostAt->diffInDays($metAt);
    }

    /**
     * Pairs of the focus pet the engine already found and that are not on the
     * list yet, best first. Pairs a family already dismissed never come back.
     *
     * @return Collection<int, PetComparison|PetSightseeing>
     */
    public function suggestions(ReviewList $reviewList, int $limit = 12): Collection
    {
        $post = $this->postOf($reviewList->focus_pet_id);

        if ($post === null) {
            return collect();
        }

        $taken = $reviewList->entries()->get(['pairable_type', 'pairable_id'])
            ->groupBy('pairable_type')
            ->map(fn (Collection $entries): array => $entries->pluck('pairable_id')->all());

        $comparisons = $this->pairsOf(PetComparison::class, $post, $taken->get((new PetComparison)->getMorphClass(), []), $limit);
        $sightings = $this->pairsOf(PetSightseeing::class, $post, $taken->get((new PetSightseeing)->getMorphClass(), []), $limit);

        return $comparisons->concat($sightings)
            ->sortByDesc('match')
            ->take($limit)
            ->values();
    }

    /**
     * Pairs of the pet the community already leans towards (positive vote
     * balance), best balance first: what a one-click list starts with.
     *
     * @return Collection<int, PetComparison|PetSightseeing>
     */
    public function endorsedPairs(Pet $pet, int $limit = 50): Collection
    {
        $post = $this->postOf($pet->id);

        if ($post === null) {
            return collect();
        }

        return $this->pairsOf(PetComparison::class, $post, [], $limit, endorsedOnly: true)
            ->concat($this->pairsOf(PetSightseeing::class, $post, [], $limit, endorsedOnly: true))
            ->sortBy([['votes_balance', 'desc'], ['match', 'desc']])
            ->take($limit)
            ->values();
    }

    /**
     * Opens a list around the pet with the default settings and drops in every
     * pair the community endorsed.
     */
    public function createForPet(Pet $pet, User $curator): ReviewList
    {
        $post = $this->postOf($pet->id);
        $petName = trim((string) $post?->getAttribute('pet_name'));

        $reviewList = $this->create([
            'title' => $petName !== '' ? "Lista de similitudes para {$petName}" : "Lista de similitudes para {$pet->reference()}",
            'focus_pet_id' => $pet->id,
        ], $curator);

        foreach ($this->endorsedPairs($pet) as $pair) {
            $this->add($reviewList, $pair, $curator);
        }

        return $reviewList;
    }

    /**
     * @param  class-string<PetComparison|PetSightseeing>  $class
     * @param  array<int, int>  $exclude
     * @return Collection<int, PetComparison>|Collection<int, PetSightseeing>
     */
    private function pairsOf(string $class, LostPet|FoundPet|SeenPet $post, array $exclude, int $limit, bool $endorsedOnly = false): Collection
    {
        $column = match (true) {
            $post instanceof LostPet => 'lost_pet_id',
            $post instanceof FoundPet => $class === PetComparison::class ? 'found_pet_id' : null,
            $post instanceof SeenPet => $class === PetSightseeing::class ? 'seen_pet_id' : null,
        };

        if ($column === null) {
            return collect();
        }

        $counterpart = $class === PetComparison::class ? 'foundPet' : 'seenPet';

        return $class::query()
            ->where($column, $post->id)
            ->whereNull('owner_dismissed_at')
            ->whereNotIn('id', $exclude)
            ->when($endorsedOnly, fn ($query) => $query->where('votes_balance', '>', 0))
            ->whereHas('lostPet', fn ($query) => $query->where('status', PostStatus::ACTIVE->value))
            ->whereHas($counterpart, fn ($query) => $query->where('status', PostStatus::ACTIVE->value))
            ->with(['lostPet.petable', $counterpart.'.petable'])
            ->when($endorsedOnly, fn ($query) => $query->orderByDesc('votes_balance'))
            ->orderByDesc('match')
            ->limit($limit)
            ->get();
    }

    private function postOf(?int $petId): LostPet|FoundPet|SeenPet|null
    {
        if ($petId === null) {
            return null;
        }

        $pet = Pet::query()->with(['lostPet', 'foundPet', 'seenPet'])->find($petId);

        if (! $pet instanceof Pet) {
            return null;
        }

        return $pet->lostPet ?? $pet->foundPet ?? $pet->seenPet;
    }

    private function expiryDays(?int $requested): int
    {
        $default = (int) config('biz.review_lists.expiry_days', 14);
        $max = (int) config('biz.review_lists.max_expiry_days', 30);

        return max(1, min($requested ?? $default, $max));
    }
}
