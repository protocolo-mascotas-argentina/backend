<?php

namespace App\Services\MatchingShowcase;

use App\Enums\NotificationType;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\MatchingShowcase;
use App\Models\Pet;
use App\Models\SeenPet;
use App\Models\User;
use App\Services\Media\MediaClassification;
use App\Services\Notifications\UserNotifier;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Permission\Exceptions\PermissionDoesNotExist;

/**
 * Keeps frozen showcases from showing what is no longer public. A snapshot
 * that references a deleted post, a deleted photo or a photo made private is
 * flagged stale and pulled off the page until staff rebuild it.
 *
 * Model events catch changes as they happen; {@see self::validateAll()} is the
 * nightly backstop for anything that bypassed them.
 */
class ShowcaseGuard
{
    public function __construct(private readonly UserNotifier $notifier) {}

    public function mediaChanged(Media $media): void
    {
        if (! $media->wasChanged('custom_properties') || MediaClassification::for($media)->visibility->isPublic()) {
            return;
        }

        $this->flag(MatchingShowcase::query()->referencingMedia($media->getKey()), 'Una foto de la vitrina dejó de ser pública.');
    }

    public function mediaRemoved(Media $media): void
    {
        $this->flag(MatchingShowcase::query()->referencingMedia($media->getKey()), 'Se eliminó una foto de la vitrina.');
    }

    public function postRemoved(LostPet|FoundPet|SeenPet $post): void
    {
        $this->flag(
            MatchingShowcase::query()->referencingPost(MatchingShowcase::postRef($post->kind()->value, $post->getKey())),
            'Se eliminó una publicación que aparece en la vitrina.',
        );
    }

    /**
     * The page says "seguimos buscando" only for open cases, so a showcased
     * lost post that changes status must refresh the cached page data.
     */
    public function postStatusChanged(LostPet $lostPet): void
    {
        if (! $lostPet->wasChanged('status')) {
            return;
        }

        $referenced = MatchingShowcase::query()
            ->referencingPost(MatchingShowcase::postRef($lostPet->kind()->value, $lostPet->getKey()))
            ->exists();

        if ($referenced) {
            Cache::forget(MatchingShowcase::PUBLIC_CACHE_KEY);
        }
    }

    /**
     * @return int showcases flagged
     */
    public function validateAll(): int
    {
        $flagged = 0;

        MatchingShowcase::query()->whereNotNull('snapshot')->whereNull('stale_at')->each(function (MatchingShowcase $showcase) use (&$flagged): void {
            $reason = $this->problemWith($showcase);

            if ($reason !== null) {
                $this->flag(MatchingShowcase::query()->whereKey($showcase->id), $reason);
                $flagged++;
            }
        });

        return $flagged;
    }

    private function problemWith(MatchingShowcase $showcase): ?string
    {
        $mediaIds = collect($showcase->media_ids ?? []);
        $media = Media::query()->whereIn('id', $mediaIds->all())->get();

        if ($media->count() < $mediaIds->unique()->count()) {
            return 'Se eliminó una foto de la vitrina.';
        }

        $restricted = $media->first(fn (Media $item): bool => ! MediaClassification::for($item)->visibility->isPublic()
            || ($item->model instanceof Pet && $item->model->hasInvalidPhoto()));

        if ($restricted !== null) {
            return 'Una foto de la vitrina dejó de ser pública.';
        }

        if ($this->missingPosts(collect($showcase->post_refs ?? []))) {
            return 'Se eliminó una publicación que aparece en la vitrina.';
        }

        return null;
    }

    /**
     * @param  Collection<int, string>  $refs
     */
    private function missingPosts(Collection $refs): bool
    {
        $models = ['lost' => LostPet::class, 'found' => FoundPet::class, 'seen' => SeenPet::class];

        return $refs
            ->map(fn (string $ref): array => explode(':', $ref, 2))
            ->groupBy(fn (array $parts): string => $parts[0])
            ->contains(function (Collection $group, string $kind) use ($models): bool {
                $ids = $group->pluck(1)->map(fn (string $id): int => (int) $id)->unique();

                return isset($models[$kind])
                    && $ids->count() > $models[$kind]::query()->whereIn('id', $ids->all())->count();
            });
    }

    /**
     * @param  Builder<MatchingShowcase>  $showcases
     */
    private function flag(Builder $showcases, string $reason): void
    {
        $showcases->whereNull('stale_at')->get()->each(function (MatchingShowcase $showcase) use ($reason): void {
            $wasPublished = $showcase->isPublished();

            $showcase->update(['stale_at' => now(), 'stale_reason' => $reason, 'published_at' => null]);

            logger()->info("Matching showcase flagged stale: SHOWCASE_ID='{$showcase->id}' REASON='{$reason}'");

            if ($wasPublished) {
                $this->bellStaff($reason);
            }
        });
    }

    private function bellStaff(string $reason): void
    {
        try {
            $staff = User::query()->permission('system')->get();
        } catch (PermissionDoesNotExist) {
            return;
        }

        foreach ($staff as $user) {
            $this->notifier->send(
                $user,
                NotificationType::ModerationQueue,
                'Una vitrina de "Cómo funciona" salió de la página',
                "{$reason} Hay que reconstruirla para volver a publicarla.",
                route('admin.matching-showcases.index'),
            );
        }
    }
}
