<?php

namespace App\Services\Feed;

use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\SeenPet;
use App\Models\User;
use App\Services\Community\CaseHelpers;
use App\Services\Community\FacePile;
use App\Utils\Enums\PostStatus;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Posts closed as a reunion during the last seven days, for the "reencuentros
 * de esta semana" row on the wall.
 *
 * A rolling week rather than the calendar one, so the row is never empty just
 * because it is Monday morning. One entry per reunion: when a lost and a found
 * post close together, the lost one tells the story (it knows how long the
 * family searched).
 *
 * Each post also carries `_helpers`: how many people lent a hand and a few of
 * their faces, so the story thanks the community by name.
 */
class WeeklyReunionsFeed
{
    public const DAYS = 7;

    public const LIMIT = 20;

    public const CACHE_KEY = 'pet-wall.weekly-reunions';

    /** @var array<string, class-string<LostPet|FoundPet|SeenPet>> */
    private const SOURCES = [
        'lost' => LostPet::class,
        'found' => FoundPet::class,
        'seen' => SeenPet::class,
    ];

    public function __construct(
        private readonly FacePile $facePile,
        private readonly CaseHelpers $caseHelpers,
    ) {}

    /**
     * Newest reunion first, each post tagged with its `_kind` like the wall does.
     *
     * @return Collection<int, LostPet|FoundPet|SeenPet>
     */
    public function recent(): Collection
    {
        return Cache::remember(self::CACHE_KEY, now()->addMinutes(10), fn (): Collection => $this->build());
    }

    /**
     * @return Collection<int, LostPet|FoundPet|SeenPet>
     */
    private function build(): Collection
    {
        $since = now()->subDays(self::DAYS)->startOfDay();
        $posts = collect();

        foreach (self::SOURCES as $kind => $modelClass) {
            $modelClass::query()
                ->with(['petable', 'location', 'reunitedPet'])
                ->where('status', PostStatus::REUNITED->value)
                ->where('reunited_at', '>=', $since)
                ->where('reunited_at', '<=', now())
                ->where('petable_type', (new Pet)->getMorphClass())
                ->orderByDesc('reunited_at')
                ->orderByDesc('id')
                ->limit(self::LIMIT)
                ->get()
                ->filter(fn ($post) => $post->petable instanceof Pet)
                ->each(fn ($post) => $post->setAttribute('_kind', $kind))
                ->each(fn ($post) => $posts->push($post));
        }

        return $posts
            ->unique(fn ($post) => 'pet:'.$post->petable_id)
            ->unique(fn ($post) => $post->reunited_pet_id ? 'reunion:'.$post->reunited_pet_id : 'post:'.$post->getMorphClass().$post->id)
            ->sortByDesc(fn ($post) => [$post->reunited_at?->getTimestamp() ?? 0, $post->id])
            ->take(self::LIMIT)
            ->each(fn ($post) => $post->setAttribute('_helpers', $this->helpers($post)))
            ->values();
    }

    /**
     * Who helped bring each pet home, for the story viewer. Plain arrays so
     * the cached feed does not carry user models around.
     *
     * @return array{count:int, faces:list<array{avatar:string, username:string}>}
     */
    private function helpers(LostPet|FoundPet|SeenPet $post): array
    {
        return [
            'count' => $this->caseHelpers->query($post)->count(),
            'faces' => $this->facePile->helpers($post, null)
                ->map(fn (User $user): array => [
                    'avatar' => $user->publicAvatarUrl(),
                    'username' => (string) $user->username,
                ])
                ->values()
                ->all(),
        ];
    }
}
