<?php

namespace App\Services\PhotoSimilarity;

use App\Enums\PetPostKind;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\MatchCase;
use App\Models\PetComparison;
use App\Models\PetPhotoSimilarityRun;
use App\Models\PetSightseeing;
use App\Models\SeenPet;
use App\Models\User;
use App\Services\Media\MediaGate;
use App\Utils\Enums\Gender;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Species;
use Illuminate\Support\Collection;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Turns the hits stored on a full photo search run into cards for the admin
 * page. Pet data is read fresh on every render, so a moderator who fixes a
 * wrong gender or species sees the correction without searching again.
 *
 * Each hit says whether the pair is already known (engine comparison, sighting
 * or open case) and which record a moderator could create for it.
 */
class FullPhotoSearchReport
{
    public const ACTION_COMPARISON = 'comparison';

    public const ACTION_SIGHTING = 'sighting';

    public function __construct(private MediaGate $mediaGate) {}

    /**
     * @return array<string, mixed>
     */
    public function seed(LostPet|FoundPet|SeenPet $seed): array
    {
        return $this->describe($seed);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function rows(PetPhotoSimilarityRun $run, LostPet|FoundPet|SeenPet $seed, User $viewer): array
    {
        $results = collect($run->results ?? []);

        if ($results->isEmpty()) {
            return [];
        }

        $posts = $this->posts($results);
        $media = Media::query()
            ->whereIn('id', $results->flatMap(fn (array $result): array => [$result['seed_media_id'], $result['media_id']])->unique()->values())
            ->get()
            ->keyBy('id');
        $known = $this->knownPairs($seed, $posts);

        $rows = [];

        foreach ($results as $result) {
            $post = $posts->get($result['kind'].':'.$result['post_id']);

            if ($post === null) {
                continue;
            }

            $sameSide = ($seed instanceof LostPet) === ($post instanceof LostPet);
            [$lostPet, $counterpart] = $seed instanceof LostPet ? [$seed, $post] : [$post, $seed];

            $rows[] = array_merge($this->describe($post), [
                'score' => (int) round($result['score'] * 100),
                'raw_score' => $result['score'],
                'tone' => match (true) {
                    $result['score'] >= 0.9 => 'high',
                    $result['score'] >= 0.8 => 'medium',
                    default => 'low',
                },
                'same_side' => $sameSide,
                'seed_photo_url' => $this->photoUrl($media->get($result['seed_media_id']), $viewer),
                'photo_url' => $this->photoUrl($media->get($result['media_id']), $viewer),
                'known' => $sameSide ? null : ($known[$lostPet->getKey().':'.$counterpart->getMorphClass().':'.$counterpart->getKey()] ?? null),
                'action' => match (true) {
                    $sameSide => null,
                    $counterpart instanceof FoundPet => self::ACTION_COMPARISON,
                    $counterpart instanceof SeenPet => self::ACTION_SIGHTING,
                    default => null,
                },
            ]);
        }

        return $rows;
    }

    /**
     * @return array<string, mixed>
     */
    private function describe(LostPet|FoundPet|SeenPet $post): array
    {
        $pet = $post->petable;
        $status = PostStatus::tryFrom((string) $post->status);
        $gender = Gender::tryFrom((string) $pet?->gender);
        $species = Species::tryFrom((string) $pet?->species);
        $date = $post->{$post->kind()->dateColumn()};

        return [
            'pet_id' => $post->petable_id,
            'kind' => $post->kind()->value,
            'kind_label' => match ($post->kind()) {
                PetPostKind::Lost => 'Perdido',
                PetPostKind::Found => 'Encontrado',
                PetPostKind::Seen => 'Avistado',
            },
            'name' => $pet?->name ?: 'Sin nombre',
            'species' => $species?->value,
            'species_label' => $species?->label() ?? 'Sin especie',
            'gender' => $gender?->value,
            'gender_label' => $gender?->label() ?? 'Sin dato',
            'status_label' => $status?->label() ?? 'Desconocido',
            'active' => $status === PostStatus::ACTIVE,
            'zone' => collect([$post->location->city, $post->location->state])->filter()->implode(', ') ?: 'Sin ubicación',
            'date' => $date ? $date->format('d/m/Y') : null,
            'edit_url' => $pet ? route('admin.pets.edit', $pet) : null,
            'profile_url' => $pet ? route('pet.profile', $pet) : null,
        ];
    }

    /**
     * @param  Collection<int, array{kind: string, post_id: int, pet_id: int, score: float, seed_media_id: int, media_id: int}>  $results
     * @return Collection<string, LostPet|FoundPet|SeenPet>
     */
    private function posts(Collection $results): Collection
    {
        /** @var Collection<string, LostPet|FoundPet|SeenPet> $posts */
        $posts = collect();

        foreach ($results->groupBy('kind') as $kind => $group) {
            $model = PetPostKind::from((string) $kind)->modelClass();

            foreach ($model::query()->whereIn('id', $group->pluck('post_id'))->with(['petable', 'location'])->get() as $post) {
                $posts->put($kind.':'.$post->getKey(), $post);
            }
        }

        return $posts;
    }

    /**
     * Pairs the platform already has a record for, keyed by
     * "lostId:counterpartMorph:counterpartId", with a label and a link.
     *
     * @param  Collection<string, LostPet|FoundPet|SeenPet>  $posts
     * @return array<string, array{label: string, url: ?string}>
     */
    private function knownPairs(LostPet|FoundPet|SeenPet $seed, Collection $posts): array
    {
        $lostIds = $seed instanceof LostPet ? collect([$seed->getKey()]) : $posts->filter(fn ($post): bool => $post instanceof LostPet)->map->getKey()->values();
        $foundIds = $seed instanceof FoundPet ? collect([$seed->getKey()]) : $posts->filter(fn ($post): bool => $post instanceof FoundPet)->map->getKey()->values();
        $seenIds = $seed instanceof SeenPet ? collect([$seed->getKey()]) : $posts->filter(fn ($post): bool => $post instanceof SeenPet)->map->getKey()->values();

        $known = [];
        $foundType = (new FoundPet)->getMorphClass();
        $seenType = (new SeenPet)->getMorphClass();

        if ($lostIds->isEmpty()) {
            return $known;
        }

        if ($foundIds->isNotEmpty()) {
            PetComparison::query()
                ->whereIn('lost_pet_id', $lostIds)
                ->whereIn('found_pet_id', $foundIds)
                ->get()
                ->each(function (PetComparison $comparison) use (&$known, $foundType): void {
                    $known[$comparison->lost_pet_id.':'.$foundType.':'.$comparison->found_pet_id] = [
                        'label' => 'Ya comparado '.(int) $comparison->match.'%',
                        'url' => route('pet.matches.show', $comparison),
                    ];
                });

            MatchCase::query()
                ->whereIn('lost_pet_id', $lostIds)
                ->whereIn('found_pet_id', $foundIds)
                ->get()
                ->each(function (MatchCase $matchCase) use (&$known, $foundType): void {
                    $known[$matchCase->lost_pet_id.':'.$foundType.':'.$matchCase->found_pet_id] = [
                        'label' => $matchCase->isOpen() ? 'Caso abierto' : 'Caso cerrado',
                        'url' => route('admin.match-cases.show', $matchCase),
                    ];
                });
        }

        if ($seenIds->isNotEmpty()) {
            PetSightseeing::query()
                ->whereIn('lost_pet_id', $lostIds)
                ->whereIn('seen_pet_id', $seenIds)
                ->get()
                ->each(function (PetSightseeing $sightseeing) use (&$known, $seenType): void {
                    $known[$sightseeing->lost_pet_id.':'.$seenType.':'.$sightseeing->seen_pet_id] = [
                        'label' => 'Avistaje ya vinculado '.(int) $sightseeing->match.'%',
                        'url' => null,
                    ];
                });
        }

        return $known;
    }

    private function photoUrl(?Media $media, User $viewer): ?string
    {
        if ($media === null || ! $this->mediaGate->allows($media, $viewer)) {
            return null;
        }

        return $this->mediaGate->url($media, 'thumbnail');
    }
}
