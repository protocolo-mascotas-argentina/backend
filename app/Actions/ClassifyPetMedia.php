<?php

namespace App\Actions;

use App\Enums\MediaCategory;
use App\Enums\MediaVisibility;
use App\Models\Pet;
use App\Models\User;
use App\Notifications\PetMediaReclassified;
use App\Services\Media\MediaClassification;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Notification;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Records what an image shows and who may see it, then makes that decision real
 * on disk.
 *
 * Restricting an image is only protection if the bytes stop being reachable, so
 * anything above the public level is moved to the private disk and anything back
 * at the public level is moved home. The move is synchronous: an operator who
 * hides a family photo must not be told it is hidden while the old URL still
 * answers.
 */
class ClassifyPetMedia
{
    public function __construct(
        private readonly MoveMediaToDisk $moveMediaToDisk,
    ) {}

    public function execute(
        Media $media,
        MediaCategory $category,
        MediaVisibility $visibility,
        User $actor,
    ): MediaClassification {
        $before = MediaClassification::for($media);

        $after = new MediaClassification(
            $category,
            $visibility,
            CarbonImmutable::now(),
            $actor->id,
        );

        foreach ($after->toCustomProperties() as $key => $value) {
            $media->setCustomProperty($key, $value);
        }

        $media->save();

        $this->moveMediaToDisk->execute($media, $this->diskFor($visibility));

        $changed = $before->category !== $after->category
            || $before->visibility !== $after->visibility;

        if ($changed) {
            $this->announce($media, $before, $after, $actor);
        }

        return $after;
    }

    private function diskFor(MediaVisibility $visibility): string
    {
        return $visibility->isPublic()
            ? (string) config('media-library.disk_name')
            : (string) config('biz.media.private_disk');
    }

    private function announce(Media $media, MediaClassification $before, MediaClassification $after, User $actor): void
    {
        $pet = $media->model;

        activity()
            ->causedBy($actor)
            ->performedOn($pet instanceof Pet ? $pet : $media)
            ->withProperties([
                'media_id' => $media->id,
                'collection' => $media->collection_name,
                'from' => ['category' => $before->category->value, 'visibility' => $before->visibility->value],
                'to' => ['category' => $after->category->value, 'visibility' => $after->visibility->value],
                'type' => 'info',
            ])
            ->log('reclasificó una foto de la mascota');

        logger()->info("Reclassified media: MEDIA_ID='{$media->id}' CATEGORY='{$after->category->value}' VISIBILITY='{$after->visibility->value}'");

        if (! $pet instanceof Pet) {
            return;
        }

        $chatId = config('services.telegram-bot-api.chat_id');

        if (empty($chatId)) {
            return;
        }

        try {
            Notification::route('telegram', $chatId)
                ->notify(new PetMediaReclassified($pet, $media->id, $before, $after, $actor));
        } catch (\Throwable $e) {
            logger()->warning('Failed to send media reclassification alert: '.$e->getMessage());
        }
    }
}
