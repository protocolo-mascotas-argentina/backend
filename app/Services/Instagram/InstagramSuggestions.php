<?php

namespace App\Services\Instagram;

use App\Enums\InstagramPostStatus;
use App\Models\FoundPet;
use App\Models\InstagramPost;
use App\Models\LostPet;
use App\Models\SeenPet;
use App\Models\User;
use App\Utils\Enums\PostStatus;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * The cases worth posting next on our Instagram, best first, for staff to
 * review and publish in one click (semi-automatic: nothing goes out alone).
 *
 * Only active posts the family allows, never sent or set aside, are judged;
 * the most recently moved of each kind are looked at, since a case nobody
 * touched in weeks fails the sign-of-life gate anyway. The list is cached for
 * a few minutes because judging reads photos from disk.
 */
class InstagramSuggestions
{
    public const LIMIT = 10;

    /**
     * Candidates judged per kind of post.
     */
    private const CANDIDATES_PER_KIND = 60;

    private const CACHE_KEY = 'instagram:suggestions';

    private const CACHE_SECONDS = 600;

    public function __construct(
        private InstagramReadiness $readiness,
    ) {}

    /**
     * @return Collection<int, InstagramSuggestion>
     */
    public function list(bool $fresh = false): Collection
    {
        if ($fresh) {
            $this->forget();
        }

        /** @var list<array{type: class-string<LostPet|FoundPet|SeenPet>, id: int, score: int, notes: list<string>, photos: int}> $ranked */
        $ranked = Cache::remember(self::CACHE_KEY, self::CACHE_SECONDS, fn (): array => $this->rank());

        $settled = InstagramPost::query()
            ->whereIn('status', InstagramReadinessResult::SETTLED_STATUSES)
            ->select('pet_id');

        $posts = collect($ranked)
            ->groupBy('type')
            ->flatMap(fn (Collection $rows, string $type): Collection => $type::query()
                ->with(['petable', 'location'])
                ->whereKey($rows->pluck('id'))
                ->where('status', PostStatus::ACTIVE->value)
                ->allowingInstagram()
                ->whereNotIn('petable_id', $settled)
                ->get()
                ->keyBy(fn ($post): string => $type.':'.$post->id));

        return collect($ranked)
            ->map(fn (array $row): ?InstagramSuggestion => isset($posts[$row['type'].':'.$row['id']])
                ? new InstagramSuggestion($posts[$row['type'].':'.$row['id']], $row['score'], $row['notes'], $row['photos'])
                : null)
            ->filter()
            ->values();
    }

    public function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Set a suggestion aside so it is not offered again; kept in the history.
     */
    public function dismiss(LostPet|FoundPet|SeenPet $post, User $user): InstagramPost
    {
        $row = InstagramPost::create([
            'pet_id' => $post->petable->id,
            'user_id' => $user->id,
            'status' => InstagramPostStatus::Dismissed,
            'caption' => '',
            'photos' => 0,
        ]);

        $this->forget();

        return $row;
    }

    /**
     * @return list<array{type: class-string<LostPet|FoundPet|SeenPet>, id: int, score: int, notes: list<string>, photos: int}>
     */
    private function rank(): array
    {
        $settled = InstagramPost::query()
            ->whereIn('status', InstagramReadinessResult::SETTLED_STATUSES)
            ->select('pet_id');

        return collect([LostPet::class, FoundPet::class, SeenPet::class])
            ->flatMap(fn (string $model): Collection => $model::query()
                ->where('status', PostStatus::ACTIVE->value)
                ->allowingInstagram()
                ->whereNotIn('petable_id', $settled)
                ->with(['petable.media', 'location', 'contact', 'user'])
                ->orderByDesc('bumped_at')
                ->orderByDesc('id')
                ->limit(self::CANDIDATES_PER_KIND)
                ->get())
            ->filter(fn ($post): bool => $post->petable !== null)
            ->map(fn ($post): InstagramReadinessResult => $this->readiness->evaluate($post))
            ->filter(fn (InstagramReadinessResult $result): bool => $result->ready)
            ->sortByDesc('score')
            ->take(self::LIMIT)
            ->map(fn (InstagramReadinessResult $result): array => [
                'type' => $result->post::class,
                'id' => (int) $result->post->id,
                'score' => $result->score,
                'notes' => $result->notes,
                'photos' => $result->photos,
            ])
            ->values()
            ->all();
    }
}
