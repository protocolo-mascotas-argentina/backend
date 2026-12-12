<?php

namespace App\Services\Media;

use App\Http\Controllers\ProtectedMediaController;
use App\Models\Pet;
use App\Models\User;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * The single place that answers "may this person see this image, and what URL do
 * we hand them for it".
 *
 * Restricted media is stored off the public disk, so its bytes are only ever
 * reachable through {@see ProtectedMediaController}, which
 * asks this gate first. Nothing else in the application should build a URL for a
 * media item by hand.
 */
class MediaGate
{
    public const PERMISSION = 'manage pet media';

    public function allows(Media $media, ?User $viewer): bool
    {
        $visibility = MediaClassification::for($media)->visibility;

        if ($visibility->isPublic()) {
            return true;
        }

        if (! $viewer instanceof User) {
            return false;
        }

        if ($viewer->can(self::PERMISSION)) {
            return true;
        }

        if ($this->belongsToPostOf($media, $viewer)) {
            return true;
        }

        return $visibility->admits($viewer);
    }

    /**
     * Whether the family behind the post owns this image. Owners always see their
     * own material, at every level, so restricting a photo never hides it from
     * the person who uploaded it.
     */
    public function belongsToPostOf(Media $media, User $viewer): bool
    {
        $subject = $media->model;

        if (! $subject instanceof Pet) {
            return false;
        }

        $post = $subject->getPostModel();

        return $post !== null && (int) $post->getAttribute('user_id') === (int) $viewer->id;
    }

    /**
     * A URL the browser can actually load. Public media is served straight off
     * the public disk; restricted media goes through the gated route, which is
     * the only reader of the private disk.
     */
    public function url(Media $media, string $conversion = ''): string
    {
        if ($conversion !== '' && ! $media->hasGeneratedConversion($conversion)) {
            $conversion = '';
        }

        if ($this->isOnPublicDisk($media, $conversion)) {
            return $media->getUrl($conversion);
        }

        return route('media.protected', [
            'media' => $media->id,
            'conversion' => $conversion !== '' ? $conversion : null,
        ]);
    }

    public function isOnPublicDisk(Media $media, string $conversion = ''): bool
    {
        $disk = $conversion !== '' ? $media->conversions_disk : $media->disk;

        return $disk === config('media-library.disk_name');
    }
}
