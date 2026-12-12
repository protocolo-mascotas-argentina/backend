<?php

namespace App\Services\Seguimiento;

use App\Enums\PetPostAbility;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\PageHit;
use App\Models\Pet;
use App\Models\PetComparison;
use App\Models\PetSightseeing;
use App\Models\SeenPet;
use App\Models\User;
use App\Utils\Enums\PostStatus;
use BeyondCode\Comments\Comment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Spatie\Activitylog\Models\Activity;

class UpdatesAggregator
{
    private const EVENTS_PER_PET_CAP = 10;

    private const TOTAL_EVENTS_CAP = 50;

    public function __construct(private readonly ?User $viewer = null) {}

    /**
     * @param  array<int, int>  $petIds
     * @return array<string, mixed>
     */
    public function build(array $petIds, ?Carbon $since): array
    {
        $petIds = array_slice($petIds, 0, 20);
        $now = now();

        $pets = Pet::query()
            ->whereIn('id', $petIds)
            ->with(['lostPet', 'foundPet', 'seenPet'])
            ->get()
            ->keyBy('id');

        $payload = [];
        $totalEvents = 0;

        $ownerPetIds = [];
        foreach ($petIds as $petId) {
            /** @var Pet|null $candidate */
            $candidate = $pets->get($petId);
            $candidatePost = $candidate?->getPostModel();

            if ($candidatePost && $this->manages($candidatePost)) {
                $ownerPetIds[] = (int) $petId;
            }
        }

        $trackingByPet = $this->loadTrackingStats($ownerPetIds);

        foreach ($petIds as $petId) {
            /** @var Pet|null $pet */
            $pet = $pets->get($petId);
            if (! $pet) {
                $payload[(string) $petId] = [
                    'summary' => null,
                    'counts' => [],
                    'events' => [],
                    'discarded' => [
                        'total' => 0,
                        'items' => [],
                    ],
                ];

                continue;
            }

            $post = $pet->getPostModel();
            if (! $post) {
                $payload[(string) $petId] = [
                    'summary' => null,
                    'counts' => [],
                    'events' => [],
                    'discarded' => [
                        'total' => 0,
                        'items' => [],
                    ],
                ];

                continue;
            }

            $isOwner = $this->manages($post);
            $tracking = $isOwner ? ($trackingByPet[$petId] ?? $this->emptyTrackingStats()) : null;

            $cacheKey = "seg:pet:{$petId}:".($since?->getTimestamp() ?? 0).':'.($isOwner ? 'o' : 'a');
            $petPayload = Cache::remember($cacheKey, 30, function () use ($pet, $post, $since, $isOwner, $tracking) {
                return $this->buildForPet($pet, $post, $since, $isOwner, $tracking);
            });

            $remaining = max(0, self::TOTAL_EVENTS_CAP - $totalEvents);
            if (count($petPayload['events']) > $remaining) {
                $petPayload['events'] = array_slice($petPayload['events'], 0, $remaining);
            }
            $totalEvents += count($petPayload['events']);

            $payload[(string) $petId] = $petPayload;
        }

        return [
            'server_time' => $now->toIso8601String(),
            'pets' => $payload,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function summary(Pet $pet): array
    {
        $post = $pet->getPostModel();
        if (! $post) {
            return [
                'mmn' => $pet->id,
                'species' => $pet->species,
                'name' => $pet->name,
                'post_type' => null,
                'status' => null,
                'thumbnail' => null,
                'url' => null,
                'is_owner' => false,
                ...PostExpiryStatus::from(null)->toArray(),
            ];
        }

        return $this->buildSummary($pet, $post, $this->manages($post), null);
    }

    /**
     * @return array<string, mixed>
     */
    private function buildForPet(Pet $pet, $post, ?Carbon $since, bool $isOwner, ?array $tracking = null): array
    {
        $events = [];
        $counts = [
            'comments' => 0,
            'messages' => 0,
            'matches' => 0,
            'sightings' => 0,
            'status_changes' => 0,
            'expiry' => 0,
        ];

        $sinceQuery = $since ?? Carbon::now()->subDays(30);

        $comments = Comment::query()
            ->where('commentable_type', Pet::class)
            ->where('commentable_id', $pet->id)
            ->where('created_at', '>', $sinceQuery)
            ->orderByDesc('created_at')
            ->limit(self::EVENTS_PER_PET_CAP)
            ->get();
        $counts['comments'] = $comments->count();
        foreach ($comments as $c) {
            $events[] = [
                'type' => 'comment',
                'at' => optional($c->created_at)->toIso8601String(),
                'preview' => $this->truncate((string) $c->comment, 140),
                'url' => route('pet.profile', ['pet' => $pet->id]).'#comments',
            ];
        }

        if ($isOwner && method_exists($post, 'messages')) {
            $messages = $post->messages()
                ->where('created_at', '>', $sinceQuery)
                ->orderByDesc('created_at')
                ->limit(self::EVENTS_PER_PET_CAP)
                ->get();
            $counts['messages'] = $messages->count();
            foreach ($messages as $m) {
                $events[] = [
                    'type' => 'message',
                    'at' => optional($m->created_at)->toIso8601String(),
                    'preview' => $this->truncate((string) $m->body, 140),
                    'unread' => is_null($m->read_at),
                    'url' => $this->postUrl($post),
                ];
            }
        }

        if ($post instanceof LostPet || $post instanceof FoundPet) {
            $matches = $this->matchesQuery($post, $sinceQuery)
                ->orderByDesc('updated_at')
                ->limit(self::EVENTS_PER_PET_CAP)
                ->get();
            $counts['matches'] = $matches->count();
            foreach ($matches as $cmp) {
                $events[] = [
                    'type' => 'match',
                    'at' => optional($cmp->updated_at)->toIso8601String(),
                    'score' => (float) $cmp->match,
                    'distance_km' => $cmp->distance,
                    'votes' => (int) $cmp->votes_balance,
                    'preview' => "Coincidencia {$cmp->match}% (a {$cmp->distance} km)",
                    'url' => route('pet.matches.show', $cmp->id),
                ];
            }
        }

        if ($post instanceof LostPet || $post instanceof SeenPet) {
            $sightings = $this->sightingsQuery($post, $sinceQuery)
                ->orderByDesc('updated_at')
                ->limit(self::EVENTS_PER_PET_CAP)
                ->get();
            $counts['sightings'] = $sightings->count();
            foreach ($sightings as $s) {
                $events[] = [
                    'type' => 'sighting',
                    'at' => optional($s->updated_at)->toIso8601String(),
                    'score' => (float) $s->match,
                    'distance_km' => $s->distance,
                    'votes' => (int) $s->votes_balance,
                    'preview' => "Avistaje {$s->match}% (a {$s->distance} km)",
                    'url' => $this->postUrl($post),
                ];
            }
        }

        if ($since !== null) {
            $expiry = PostExpiryStatus::from($post->expires_at ?? null);
            if ($expiry->justExpiredSince($since)) {
                $counts['expiry']++;
                $events[] = [
                    'type' => 'expired',
                    'at' => $expiry->expiresAt->toIso8601String(),
                    'preview' => 'La publicación expiró',
                    'url' => $this->postUrl($post),
                ];
            } elseif ($expiry->isExpiringSoon) {
                $counts['expiry']++;
                $events[] = [
                    'type' => 'expiring_soon',
                    'at' => $expiry->expiresAt->toIso8601String(),
                    'preview' => "La publicación expira en {$expiry->daysUntil} día(s)",
                    'url' => $this->postUrl($post),
                ];
            }

            $renewedAt = $post->auto_renewed_at ?? null;
            if ($renewedAt instanceof Carbon && $renewedAt->gt($since)) {
                $counts['status_changes']++;
                $events[] = [
                    'type' => 'renewed',
                    'at' => $renewedAt->toIso8601String(),
                    'preview' => 'La publicación fue renovada',
                    'url' => $this->postUrl($post),
                ];
            }

            $updatedAt = $post->updated_at ?? null;
            if ($updatedAt instanceof Carbon && $updatedAt->gt($since) && $post->status !== PostStatus::ACTIVE->value) {
                $counts['status_changes']++;
                $events[] = [
                    'type' => 'status_change',
                    'at' => $updatedAt->toIso8601String(),
                    'preview' => 'Cambió el estado: '.$this->statusLabel((string) $post->status),
                    'url' => $this->postUrl($post),
                ];
            }
        }

        usort($events, fn ($a, $b) => strcmp((string) ($b['at'] ?? ''), (string) ($a['at'] ?? '')));
        $events = array_slice($events, 0, self::EVENTS_PER_PET_CAP);

        return [
            'summary' => $this->buildSummary($pet, $post, $isOwner, $tracking),
            'counts' => $counts,
            'events' => $events,
            'discarded' => $this->buildDiscarded($post),
        ];
    }

    /**
     * @return array{total:int,items:array<int,array<string,mixed>>}
     */
    private function buildDiscarded(LostPet|FoundPet|SeenPet $post): array
    {
        $items = collect();

        if ($post instanceof LostPet) {
            $comparisonItems = PetComparison::query()
                ->with(['foundPet.petable'])
                ->where('lost_pet_id', $post->id)
                ->where('votes_balance', '<=', 0)
                ->orderByDesc('updated_at')
                ->get()
                ->map(function (PetComparison $comparison) {
                    $counterpart = $comparison->foundPet;

                    return [
                        'id' => "comparison-{$comparison->id}",
                        'type' => 'found',
                        'title' => $counterpart?->pet_name ?: ($counterpart?->petable?->name ?: 'Mascota encontrada'),
                        'thumbnail' => $counterpart?->getThumbnailURL(),
                        'match' => (float) $comparison->match,
                        'votes' => (int) $comparison->votes_balance,
                        'at' => optional($comparison->updated_at)->toIso8601String(),
                        'detail_url' => route('pet.matches.show', $comparison->id),
                        'pet_url' => $counterpart?->petable_id ? route('pet.profile', ['pet' => $counterpart->petable_id]) : null,
                    ];
                });

            $sightingItems = PetSightseeing::query()
                ->with(['seenPet.petable'])
                ->where('lost_pet_id', $post->id)
                ->where('votes_balance', '<=', 0)
                ->orderByDesc('updated_at')
                ->get()
                ->map(function (PetSightseeing $sighting) {
                    $counterpart = $sighting->seenPet;

                    return [
                        'id' => "sighting-{$sighting->id}",
                        'type' => 'seen',
                        'title' => $counterpart?->pet_name ?: ($counterpart?->petable?->name ?: 'Mascota avistada'),
                        'thumbnail' => $counterpart?->getThumbnailURL(),
                        'match' => (float) $sighting->match,
                        'votes' => (int) $sighting->votes_balance,
                        'at' => optional($sighting->updated_at)->toIso8601String(),
                        'detail_url' => route('pet.sightseeings.show', $sighting->id),
                        'pet_url' => $counterpart?->petable_id ? route('pet.profile', ['pet' => $counterpart->petable_id]) : null,
                    ];
                });

            $items = $comparisonItems->concat($sightingItems);
        }

        if ($post instanceof FoundPet) {
            $items = PetComparison::query()
                ->with(['lostPet.petable'])
                ->where('found_pet_id', $post->id)
                ->where('votes_balance', '<=', 0)
                ->orderByDesc('updated_at')
                ->get()
                ->map(function (PetComparison $comparison) {
                    $counterpart = $comparison->lostPet;

                    return [
                        'id' => "comparison-{$comparison->id}",
                        'type' => 'found',
                        'title' => $counterpart?->pet_name ?: ($counterpart?->petable?->name ?: 'Mascota perdida'),
                        'thumbnail' => $counterpart?->getThumbnailURL(),
                        'match' => (float) $comparison->match,
                        'votes' => (int) $comparison->votes_balance,
                        'at' => optional($comparison->updated_at)->toIso8601String(),
                        'detail_url' => route('pet.matches.show', $comparison->id),
                        'pet_url' => $counterpart?->petable_id ? route('pet.profile', ['pet' => $counterpart->petable_id]) : null,
                    ];
                });
        }

        if ($post instanceof SeenPet) {
            $items = PetSightseeing::query()
                ->with(['lostPet.petable'])
                ->where('seen_pet_id', $post->id)
                ->where('votes_balance', '<=', 0)
                ->orderByDesc('updated_at')
                ->get()
                ->map(function (PetSightseeing $sighting) {
                    $counterpart = $sighting->lostPet;

                    return [
                        'id' => "sighting-{$sighting->id}",
                        'type' => 'seen',
                        'title' => $counterpart?->pet_name ?: ($counterpart?->petable?->name ?: 'Mascota perdida'),
                        'thumbnail' => $counterpart?->getThumbnailURL(),
                        'match' => (float) $sighting->match,
                        'votes' => (int) $sighting->votes_balance,
                        'at' => optional($sighting->updated_at)->toIso8601String(),
                        'detail_url' => route('pet.sightseeings.show', $sighting->id),
                        'pet_url' => $counterpart?->petable_id ? route('pet.profile', ['pet' => $counterpart->petable_id]) : null,
                    ];
                });
        }

        $items = $items
            ->sortByDesc('at')
            ->values();

        return [
            'total' => $items->count(),
            'items' => $items->take(20)->all(),
        ];
    }

    private function manages(Model $post): bool
    {
        return $this->viewer?->can(PetPostAbility::Manage, $post) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    private function buildSummary(Pet $pet, $post, bool $isOwner, ?array $tracking = null): array
    {
        $expiry = PostExpiryStatus::from($post->expires_at ?? null);

        return [
            'mmn' => $pet->id,
            'species' => $pet->species,
            'name' => $pet->name,
            'post_type' => $this->postType($post),
            'status' => (string) $post->status,
            'status_label' => $this->statusLabel((string) $post->status),
            'thumbnail' => $this->thumbnailUrl($post),
            'url' => $this->postUrl($post),
            'is_owner' => $isOwner,
            'tracking' => $isOwner ? ($tracking ?? $this->trackingStats($pet)) : null,
            ...$expiry->toArray(),
        ];
    }

    /**
     * @param  array<int, int>  $petIds
     * @return array<int, array<string, array<string, int>>>
     */
    private function loadTrackingStats(array $petIds): array
    {
        if ($petIds === []) {
            return [];
        }

        $petIds = array_values(array_unique(array_map('intval', $petIds)));
        $identifiers = array_map(fn (int $petId) => "pet_profile_{$petId}", $petIds);
        $startOfWeek = now()->startOfWeek();

        $totalVisitsByIdentifier = PageHit::query()
            ->selectRaw('identifier, count(*) as aggregate')
            ->whereIn('identifier', $identifiers)
            ->groupBy('identifier')
            ->pluck('aggregate', 'identifier');

        $weekVisitsByIdentifier = PageHit::query()
            ->selectRaw('identifier, count(*) as aggregate')
            ->whereIn('identifier', $identifiers)
            ->where('hit_at', '>=', $startOfWeek)
            ->groupBy('identifier')
            ->pluck('aggregate', 'identifier');

        $totalClicksByPet = Activity::query()
            ->selectRaw('subject_id, count(*) as aggregate')
            ->where('subject_type', Pet::class)
            ->whereIn('subject_id', $petIds)
            ->where('description', 'Solicita datos de contacto')
            ->groupBy('subject_id')
            ->pluck('aggregate', 'subject_id');

        $weekClicksByPet = Activity::query()
            ->selectRaw('subject_id, count(*) as aggregate')
            ->where('subject_type', Pet::class)
            ->whereIn('subject_id', $petIds)
            ->where('description', 'Solicita datos de contacto')
            ->where('created_at', '>=', $startOfWeek)
            ->groupBy('subject_id')
            ->pluck('aggregate', 'subject_id');

        $trackingByPet = [];
        foreach ($petIds as $petId) {
            $identifier = "pet_profile_{$petId}";
            $trackingByPet[$petId] = [
                'total' => [
                    'visits' => (int) ($totalVisitsByIdentifier[$identifier] ?? 0),
                    'clicks' => (int) ($totalClicksByPet[$petId] ?? 0),
                ],
                'week' => [
                    'visits' => (int) ($weekVisitsByIdentifier[$identifier] ?? 0),
                    'clicks' => (int) ($weekClicksByPet[$petId] ?? 0),
                ],
            ];
        }

        return $trackingByPet;
    }

    /**
     * @return array<string, array<string, int>>
     */
    private function emptyTrackingStats(): array
    {
        return [
            'total' => ['visits' => 0, 'clicks' => 0],
            'week' => ['visits' => 0, 'clicks' => 0],
        ];
    }

    /**
     * @return array<string, array<string, int>>
     */
    private function trackingStats(Pet $pet): array
    {
        $identifier = "pet_profile_{$pet->id}";
        $startOfWeek = now()->startOfWeek();

        return [
            'total' => [
                'visits' => PageHit::query()
                    ->where('identifier', $identifier)
                    ->count(),
                'clicks' => Activity::query()
                    ->where('subject_type', Pet::class)
                    ->where('subject_id', $pet->id)
                    ->where('description', 'Solicita datos de contacto')
                    ->count(),
            ],
            'week' => [
                'visits' => PageHit::query()
                    ->where('identifier', $identifier)
                    ->where('hit_at', '>=', $startOfWeek)
                    ->count(),
                'clicks' => Activity::query()
                    ->where('subject_type', Pet::class)
                    ->where('subject_id', $pet->id)
                    ->where('description', 'Solicita datos de contacto')
                    ->where('created_at', '>=', $startOfWeek)
                    ->count(),
            ],
        ];
    }

    private function matchesQuery(LostPet|FoundPet $post, Carbon $since)
    {
        $field = $post instanceof LostPet ? 'lost_pet_id' : 'found_pet_id';

        return PetComparison::query()
            ->where($field, $post->id)
            ->where('votes_balance', '>', 0)
            ->where('updated_at', '>', $since);
    }

    private function sightingsQuery(LostPet|SeenPet $post, Carbon $since)
    {
        $field = $post instanceof LostPet ? 'lost_pet_id' : 'seen_pet_id';

        return PetSightseeing::query()
            ->where($field, $post->id)
            ->where('votes_balance', '>', 0)
            ->where('updated_at', '>', $since);
    }

    private function postType($post): string
    {
        return match (true) {
            $post instanceof LostPet => 'lost',
            $post instanceof FoundPet => 'found',
            $post instanceof SeenPet => 'seen',
            default => 'unknown',
        };
    }

    private function postUrl($post): string
    {
        $petId = $post->petable_id ?? null;
        if (! $petId) {
            return route('home');
        }

        return route('pet.profile', ['pet' => $petId]);
    }

    private function thumbnailUrl($post): ?string
    {
        if (method_exists($post, 'getThumbnailURL')) {
            try {
                return $post->getThumbnailURL();
            } catch (\Throwable $e) {
                return null;
            }
        }

        return null;
    }

    private function statusLabel(string $status): string
    {
        return match ($status) {
            PostStatus::ACTIVE->value => 'activa',
            PostStatus::ADOPTED->value => 'adoptada',
            PostStatus::DECEASED->value => 'fallecida',
            PostStatus::REUNITED->value => 'reencontrada',
            PostStatus::EXPIRED->value => 'expirada',
            PostStatus::DESISTED->value => 'desistida',
            PostStatus::UNREACHABLE->value => 'sin contacto',
            default => $status,
        };
    }

    private function truncate(string $value, int $limit): string
    {
        $value = trim(strip_tags($value));
        if (mb_strlen($value) <= $limit) {
            return $value;
        }

        return mb_substr($value, 0, $limit - 1).'…';
    }
}
