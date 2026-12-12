<?php

namespace App\Services\CaseBriefing;

use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\MatchCase;
use App\Models\Pet;
use App\Models\PostCheckin;
use App\Utils\Enums\FoundPetCareFlag;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Turns a pasted list of MMN references into the entries of the printable
 * case briefing, in the order the team typed them.
 */
class CaseBriefingBuilder
{
    /**
     * How many cases one briefing takes: about a dozen A4 sheets.
     */
    public const MAX_CASES = 60;

    /**
     * Read the references out of whatever the team pasted: "MMN 12, mmn-40",
     * one per line, or bare ids. Anything carrying another prefix (an MMS, an
     * MMC) is reported back instead of being read as a pet id.
     *
     * @return array{ids: array<int, int>, unrecognized: array<int, string>}
     */
    public function parse(string $input): array
    {
        $compacted = (string) preg_replace('/\b(MM[A-Z])[\s\-#]+(?=\d)/i', '$1', $input);

        $ids = [];
        $unrecognized = [];

        foreach (preg_split('/[\s,;]+/', $compacted, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $token) {
            $id = Pet::parseReference($token);

            if ($id === null || $id === 0) {
                $unrecognized[] = $token;

                continue;
            }

            $ids[] = $id;
        }

        return [
            'ids' => array_values(array_unique($ids)),
            'unrecognized' => array_values(array_unique($unrecognized)),
        ];
    }

    /**
     * @param  array<int, int>  $ids
     * @return Collection<int, CaseBriefingEntry>
     */
    public function build(array $ids): Collection
    {
        $ids = array_slice($ids, 0, self::MAX_CASES);

        $pets = Pet::query()
            ->whereKey($ids)
            ->with([
                'lostPet.location', 'lostPet.contact',
                'foundPet.location', 'foundPet.contact',
                'seenPet.location', 'seenPet.contact',
                'comments' => fn ($query) => $query->latest('id'),
            ])
            ->get()
            ->each(fn (Pet $pet) => $pet->getCasePost()?->setRelation('petable', $pet))
            ->keyBy('id');

        $lostPosts = new EloquentCollection($pets->map->lostPet->filter()->values()->all());
        $foundPosts = new EloquentCollection($pets->map->foundPet->filter()->values()->all());

        $lostPosts->loadCount(['similars', 'possibleSightings']);
        $foundPosts->loadCount('similars');

        $matchCases = MatchCase::query()
            ->where(fn ($query) => $query
                ->whereIn('lost_pet_id', $lostPosts->modelKeys())
                ->orWhereIn('found_pet_id', $foundPosts->modelKeys()))
            ->latest('id')
            ->get();

        $checkins = PostCheckin::query()
            ->whereIn('pet_id', $pets->keys())
            ->latest('id')
            ->get()
            ->unique('pet_id')
            ->keyBy('pet_id');

        return collect($ids)
            ->filter(fn (int $id): bool => $pets->has($id))
            ->map(function (int $id) use ($pets, $matchCases, $checkins): CaseBriefingEntry {
                /** @var Pet $pet */
                $pet = $pets->get($id);
                $post = $pet->getCasePost();
                $comment = $pet->comments->first();

                return new CaseBriefingEntry(
                    pet: $pet,
                    post: $post,
                    thumbnailUrl: $post?->getThumbnailURL(),
                    similarsCount: $post instanceof LostPet || $post instanceof FoundPet ? (int) $post->similars_count : 0,
                    sightingsCount: $post instanceof LostPet ? (int) $post->possible_sightings_count : 0,
                    matchCases: $this->matchCasesOf($post, $matchCases),
                    lastCheckin: $checkins->get($id),
                    careFlags: $post instanceof FoundPet
                        ? array_map(fn (FoundPetCareFlag $flag): string => $flag->label(), $post->activeCareFlags())
                        : [],
                    lastComment: $comment ? Str::limit(strip_tags((string) $comment->getAttribute('comment')), 140) : null,
                    lastCommentAt: $comment?->getAttribute('created_at'),
                );
            })
            ->values();
    }

    /**
     * The coincidences the case takes part in, open ones first.
     *
     * @param  Collection<int, MatchCase>  $matchCases
     * @return Collection<int, MatchCase>
     */
    private function matchCasesOf(mixed $post, Collection $matchCases): Collection
    {
        $column = match (true) {
            $post instanceof LostPet => 'lost_pet_id',
            $post instanceof FoundPet => 'found_pet_id',
            default => null,
        };

        if ($column === null) {
            return collect();
        }

        return $matchCases
            ->where($column, $post->getKey())
            ->sortBy(fn (MatchCase $matchCase): int => $matchCase->state->isOpen() ? 0 : 1)
            ->values();
    }
}
