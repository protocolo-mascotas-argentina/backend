<?php

namespace App\Services\Dashboard;

use App\Enums\PetPostAbility;
use App\Models\LostPet;
use App\Models\PetComparison;
use App\Models\PetSightseeing;
use App\Models\QuickSightseeing;
use App\Models\User;
use App\Services\Journey\BuildJourney;
use App\Services\Journey\PresentJourney;
use App\Services\Journey\SyncJourneyProgress;
use App\Services\MobileApp\AppStats;
use App\Services\Velitas\Velitas;
use App\Utils\Enums\PostStatus;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;

/**
 * Real data behind the family (lost pet owner) dashboard panel.
 *
 * Everything here reflects what the platform actually did: posts the family
 * published, comparisons the matching engine produced, sightings a moderator
 * linked, and messages received. Nothing is promised on the platform's behalf.
 */
class FamilyPanel
{
    protected const MATCHES_LIMIT = 5;

    protected const SIGHTINGS_LIMIT = 5;

    public function __construct(
        private BuildJourney $journeyBuilder,
        private SyncJourneyProgress $journeySync,
        private PresentJourney $journeyPresenter,
        private PostVisitors $postVisitors,
        private Velitas $velitas,
        private AppStats $appStats,
    ) {}

    /**
     * Journey summary per pet id, so each post card can show where its search
     * stands without the view doing lookups.
     *
     * @var array<int, array<string, mixed>>
     */
    private array $journeys = [];

    /**
     * @return array{
     *     stats: array<int, array{label: string, value: string, hint: string, icon: string, tone: string}>,
     *     posts: array<int, array<string, mixed>>,
     *     matches: array<int, array<string, mixed>>,
     *     sightings: array<int, array<string, mixed>>,
     *     possibleSightings: array<int, array<string, mixed>>,
     *     messagesCount: int
     * }
     */
    public function for(User $user): array
    {
        $posts = $this->activePosts($user);

        $this->journeys = $this->journeysFor($posts);

        $matches = $this->matches($posts);
        $sightings = $this->sightings($posts);
        $possibleSightings = $this->possibleSightings($posts);
        $messagesCount = $posts->sum('messages_count');
        $searchDays = $this->longestSearchInDays($posts);

        return [
            'stats' => [
                [
                    'label' => 'Días de búsqueda',
                    'value' => $searchDays === null ? '—' : (string) $searchDays,
                    'hint' => $posts->count() > 1 ? 'la búsqueda más larga' : 'desde que se perdió',
                    'icon' => 'clock',
                    'tone' => 'primary',
                ],
                [
                    'label' => 'Coincidencias sugeridas',
                    'value' => (string) $posts->sum('similars_count'),
                    'hint' => 'para revisar',
                    'icon' => 'sparkles',
                    'tone' => 'info',
                ],
                [
                    'label' => 'Avistajes posibles',
                    'value' => (string) $posts->sum('possible_sightings_count'),
                    'hint' => 'mascotas parecidas vistas en la calle',
                    'icon' => 'eye',
                    'tone' => 'error',
                ],
                [
                    'label' => 'Avistamientos vinculados',
                    'value' => (string) $posts->sum('quick_sightseeings_count'),
                    'hint' => 'reportes asociados a tu publicación',
                    'icon' => 'eye',
                    'tone' => 'info',
                ],
                [
                    'label' => 'Pasos del recorrido',
                    'value' => $this->journeyStatValue(),
                    'hint' => 'acciones concretas de búsqueda',
                    'icon' => 'check',
                    'tone' => 'success',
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
            'matches' => $matches,
            'sightings' => $sightings,
            'possibleSightings' => $possibleSightings,
            'messagesCount' => $messagesCount,
        ];
    }

    /**
     * @return Collection<int, LostPet>
     */
    protected function activePosts(User $user): Collection
    {
        return LostPet::query()
            ->managedBy($user)
            ->where('status', PostStatus::ACTIVE->value)
            ->with([
                'petable.lostPet',
                'petable.media',
                'location',
                'similars.foundPet.petable.media',
                'similars.foundPet.location',
                'quickSightseeings',
                'possibleSightings' => fn ($query) => $query->freshestFirst()->limit(self::SIGHTINGS_LIMIT),
                'possibleSightings.seenPet.petable.media',
                'possibleSightings.seenPet.location',
            ])
            ->withCount(['similars', 'quickSightseeings', 'messages', 'possibleSightings'])
            ->orderBy('lost_at')
            ->get();
    }

    /**
     * @param  Collection<int, LostPet>  $posts
     * @return array<int, array<string, mixed>>
     */
    protected function presentPosts(Collection $posts, User $user): array
    {
        return $posts->map(fn (LostPet $post): array => [
            'name' => $post->pet_name ?: 'Mascota sin nombre',
            'coManaged' => ! $user->can(PetPostAbility::Own, $post),
            'thumb' => $post->getThumbnailURL(),
            'details' => collect([
                $post->petable?->breed,
                $post->location?->friendly_area,
            ])->filter()->implode(' · '),
            'lostAt' => $post->lost_at?->format('d/m/Y'),
            'searchDays' => $post->lost_at ? (int) $post->lost_at->diffInDays(now()) : null,
            'expiresAt' => $post->expires_at?->format('d/m/Y'),
            'expired' => (bool) $post->expires_at?->isPast(),
            'url' => route('pet.profile', $post->petable_id),
            'matchesUrl' => route('similar-found.index', $post),
            'matchesCount' => (int) $post->similars_count,
            'journeyUrl' => route('pet.journey.show', $post->petable_id),
            'reunionUrl' => route('pet.action.reunited.create', $post->petable_id),
            'visitors' => $this->postVisitors->for($post),
            'journey' => $this->journeys[$post->petable_id] ?? null,
            'velitas' => $this->velitas->summary($post, $user),
            'reach' => $post->status === PostStatus::ACTIVE->value ? $this->appStats->reachOfPost($post) : null,
        ])->all();
    }

    /**
     * Builds (and auto-completes) the journey of every active post, keyed by pet.
     *
     * @param  Collection<int, LostPet>  $posts
     * @return array<int, array<string, mixed>>
     */
    protected function journeysFor(Collection $posts): array
    {
        $journeys = [];

        foreach ($posts as $post) {
            $pet = $post->petable;

            if ($pet === null) {
                continue;
            }

            $progress = $this->journeyBuilder->handle($pet);

            if ($progress === null) {
                continue;
            }

            $this->journeySync->handle($progress);

            $journeys[$pet->id] = $this->journeyPresenter->handle(
                $progress->fresh(['states.step'])->setRelation('pet', $pet)
            );
        }

        return $journeys;
    }

    /**
     * Steps done across every active search, as "done/total".
     */
    protected function journeyStatValue(): string
    {
        if ($this->journeys === []) {
            return '—';
        }

        $done = array_sum(array_column($this->journeys, 'done'));
        $total = array_sum(array_column($this->journeys, 'total'));

        return "{$done}/{$total}";
    }

    /**
     * Comparisons the matching engine produced for these posts, best first.
     *
     * @param  Collection<int, LostPet>  $posts
     * @return array<int, array<string, mixed>>
     */
    protected function matches(Collection $posts): array
    {
        $showPetName = $posts->count() > 1;

        return $posts
            ->flatMap(fn (LostPet $post): SupportCollection => $post->similars->map(
                fn (PetComparison $comparison): array => [
                    'title' => 'Encontrada en '.($comparison->foundPet?->location?->friendly_area ?: 'zona sin definir'),
                    'meta' => collect([
                        $showPetName ? 'para '.($post->pet_name ?: 'tu publicación') : null,
                        $comparison->distance !== null ? ((int) $comparison->distance).' km' : null,
                        $comparison->foundPet?->found_at?->diffForHumans(),
                    ])->filter()->implode(' · '),
                    'badge' => ((int) $comparison->match).'%',
                    'tone' => $this->matchTone((int) $comparison->match),
                    'url' => route('pet.matches.show', $comparison),
                    'thumb' => $comparison->foundPet?->getThumbnailURL(),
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
     * @param  Collection<int, LostPet>  $posts
     * @return array<int, array<string, mixed>>
     */
    protected function sightings(Collection $posts): array
    {
        return $posts
            ->flatMap(fn (LostPet $post): SupportCollection => $post->quickSightseeings->map(
                fn (QuickSightseeing $sighting): array => [
                    'title' => $sighting->manual_location ?: 'Avistamiento sin ubicación',
                    'meta' => $sighting->seen_at?->diffForHumans() ?? '',
                    'seenAt' => $sighting->seen_at,
                ]
            ))
            ->sortByDesc('seenAt')
            ->take(self::SIGHTINGS_LIMIT)
            ->map(fn (array $sighting): array => collect($sighting)->except('seenAt')->all())
            ->values()
            ->all();
    }

    /**
     * Street sightings the engine found alike, urgent ones first, then freshest.
     *
     * @param  Collection<int, LostPet>  $posts
     * @return array<int, array<string, mixed>>
     */
    protected function possibleSightings(Collection $posts): array
    {
        $showPetName = $posts->count() > 1;

        return $posts
            ->flatMap(fn (LostPet $post): SupportCollection => $post->possibleSightings->map(
                fn (PetSightseeing $sighting): array => [
                    'title' => ($sighting->isUrgent() ? 'URGENTE · ' : '').'Vista en '.($sighting->seenPet?->location?->friendly_area ?: 'zona sin definir'),
                    'meta' => collect([
                        $showPetName ? 'para '.($post->pet_name ?: 'tu publicación') : null,
                        $sighting->distance !== null ? ((int) $sighting->distance).' km' : null,
                        $sighting->seenPet?->seen_at?->diffForHumans(),
                    ])->filter()->implode(' · '),
                    'badge' => ((int) $sighting->match).'%',
                    'tone' => $sighting->isUrgent() ? 'error' : $this->matchTone((int) $sighting->match),
                    'url' => route('pet.sightseeings.show', $sighting),
                    'thumb' => $sighting->seenPet?->getThumbnailURL(),
                    'urgent' => $sighting->isUrgent(),
                    'seenAt' => $sighting->seenPet?->seen_at?->getTimestamp() ?? 0,
                ]
            ))
            ->sortBy([['urgent', 'desc'], ['seenAt', 'desc']])
            ->take(self::SIGHTINGS_LIMIT)
            ->map(fn (array $sighting): array => collect($sighting)->except(['urgent', 'seenAt'])->all())
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, LostPet>  $posts
     */
    protected function longestSearchInDays(Collection $posts): ?int
    {
        $oldest = $posts->pluck('lost_at')->filter()->min();

        return $oldest === null ? null : (int) $oldest->diffInDays(now());
    }
}
