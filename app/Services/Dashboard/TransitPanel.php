<?php

namespace App\Services\Dashboard;

use App\Enums\PetPostAbility;
use App\Models\FoundPet;
use App\Models\PetComparison;
use App\Models\User;
use App\Services\Velitas\Velitas;
use App\Utils\Enums\PostStatus;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;

/**
 * Real data behind the transit (found pet holder) dashboard panel.
 *
 * Only what the platform actually recorded: the posts this user published,
 * the comparisons the matching engine produced against active searches, and
 * the messages they received.
 */
class TransitPanel
{
    protected const MATCHES_LIMIT = 5;

    public function __construct(
        private PostVisitors $postVisitors,
        private Velitas $velitas,
    ) {}

    /**
     * @return array{
     *     stats: array<int, array{label: string, value: string, hint: string, icon: string, tone: string}>,
     *     posts: array<int, array<string, mixed>>,
     *     matches: array<int, array<string, mixed>>,
     *     messagesCount: int
     * }
     */
    public function for(User $user): array
    {
        $posts = $this->activePosts($user);

        $messagesCount = $posts->sum('messages_count');
        $transitDays = $this->longestTransitInDays($posts);

        return [
            'stats' => [
                [
                    'label' => 'Días en tránsito',
                    'value' => $transitDays === null ? '—' : (string) $transitDays,
                    'hint' => $posts->count() > 1 ? 'el tránsito más largo' : 'desde que la encontraste',
                    'icon' => 'clock',
                    'tone' => 'primary',
                ],
                [
                    'label' => 'Búsquedas parecidas',
                    'value' => (string) $posts->sum('similars_count'),
                    'hint' => 'para revisar',
                    'icon' => 'sparkles',
                    'tone' => 'info',
                ],
                [
                    'label' => 'Mensajes recibidos',
                    'value' => (string) $messagesCount,
                    'hint' => 'en tus publicaciones',
                    'icon' => 'mail',
                    'tone' => 'info',
                ],
            ],
            'posts' => $this->presentPosts($posts, $user),
            'matches' => $this->matches($posts),
            'messagesCount' => $messagesCount,
        ];
    }

    /**
     * @return Collection<int, FoundPet>
     */
    protected function activePosts(User $user): Collection
    {
        return FoundPet::query()
            ->managedBy($user)
            ->where('status', PostStatus::ACTIVE->value)
            ->with([
                'petable.lostPet',
                'petable.foundPet',
                'petable.media',
                'location',
                'similars.lostPet.petable.media',
                'similars.lostPet.location',
            ])
            ->withCount(['similars', 'messages'])
            ->orderBy('found_at')
            ->get();
    }

    /**
     * @param  Collection<int, FoundPet>  $posts
     * @return array<int, array<string, mixed>>
     */
    protected function presentPosts(Collection $posts, User $user): array
    {
        return $posts->map(fn (FoundPet $post): array => [
            'name' => $post->pet_name ?: 'Mascota sin nombre',
            'coManaged' => ! $user->can(PetPostAbility::Own, $post),
            'thumb' => $post->getThumbnailURL(),
            'details' => collect([
                $post->petable?->breed,
                $post->location?->friendly_area,
            ])->filter()->implode(' · '),
            'foundAt' => $post->found_at?->format('d/m/Y'),
            'transitDays' => $post->found_at ? (int) $post->found_at->diffInDays(now()) : null,
            'expiresAt' => $post->expires_at?->format('d/m/Y'),
            'expired' => (bool) $post->expires_at?->isPast(),
            'url' => route('pet.profile', $post->petable_id),
            'matchesUrl' => route('similar-lost.index', $post),
            'matchesCount' => (int) $post->similars_count,
            'reunionUrl' => route('pet.action.reunited.create', $post->petable_id),
            'visitors' => $this->postVisitors->for($post),
            'velitas' => $this->velitas->summary($post, $user),
        ])->all();
    }

    /**
     * Active searches the matching engine paired with these posts, best first.
     *
     * @param  Collection<int, FoundPet>  $posts
     * @return array<int, array<string, mixed>>
     */
    protected function matches(Collection $posts): array
    {
        $showPetName = $posts->count() > 1;

        return $posts
            ->flatMap(fn (FoundPet $post): SupportCollection => $post->similars->map(
                fn (PetComparison $comparison): array => [
                    'title' => $comparison->lostPet?->pet_name
                        ? 'Buscan a '.$comparison->lostPet->pet_name
                        : 'Búsqueda sin nombre',
                    'meta' => collect([
                        $showPetName ? 'contra '.($post->pet_name ?: 'tu publicación') : null,
                        $comparison->lostPet?->location?->friendly_area,
                        $comparison->distance !== null ? ((int) $comparison->distance).' km' : null,
                    ])->filter()->implode(' · '),
                    'badge' => ((int) $comparison->match).'%',
                    'tone' => $this->matchTone((int) $comparison->match),
                    'url' => route('pet.matches.show', $comparison),
                    'thumb' => $comparison->lostPet?->getThumbnailURL(),
                    'score' => (int) $comparison->match,
                ]
            ))
            ->sortByDesc('score')
            ->take(self::MATCHES_LIMIT)
            ->map(fn (array $match): array => collect($match)->except('score')->all())
            ->values()
            ->all();
    }

    protected function matchTone(int $percentage): string
    {
        return match (true) {
            $percentage >= 80 => 'success',
            $percentage >= 65 => 'warning',
            default => 'neutral',
        };
    }

    /**
     * @param  Collection<int, FoundPet>  $posts
     */
    protected function longestTransitInDays(Collection $posts): ?int
    {
        $oldest = $posts->pluck('found_at')->filter()->min();

        return $oldest === null ? null : (int) $oldest->diffInDays(now());
    }
}
