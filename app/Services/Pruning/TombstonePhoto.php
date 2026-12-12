<?php

namespace App\Services\Pruning;

use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\PetPostTombstone;
use App\Models\SeenPet;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Encoders\WebpEncoder;
use Intervention\Image\Laravel\Facades\Image;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Throwable;

/**
 * The one small photo a tombstone keeps for audits: the pet's first public
 * shot (never a reserved or internal one, rule 11), or the legacy upload of
 * older posts, scaled to fit SIZE px as WebP on the media-private disk.
 */
class TombstonePhoto
{
    public const int SIZE = 200;

    /**
     * Writes the copy and returns its path on PetPostTombstone::PHOTO_DISK,
     * or null when the post has no public photo (or it can't be read).
     */
    public function keep(LostPet|FoundPet|SeenPet $post, ?Pet $pet): ?string
    {
        $binary = $this->source($post, $pet);

        if ($binary === null) {
            return null;
        }

        try {
            $image = Image::decodeBinary($binary);
            $image->scaleDown(width: self::SIZE, height: self::SIZE);
            $encoded = (string) $image->encode(new WebpEncoder(quality: 70));
        } catch (Throwable $e) {
            Log::warning("PRUNE: could not shrink the photo of {$post->kind()->value} post #{$post->getKey()}: {$e->getMessage()}");

            return null;
        }

        $path = 'tombstones/'.$post->kind()->value.'/'.$post->getKey().'-'.Str::random(8).'.webp';
        Storage::disk(PetPostTombstone::PHOTO_DISK)->put($path, $encoded);

        return $path;
    }

    public function forget(?string $path): void
    {
        if ($path !== null) {
            Storage::disk(PetPostTombstone::PHOTO_DISK)->delete($path);
        }
    }

    private function source(LostPet|FoundPet|SeenPet $post, ?Pet $pet): ?string
    {
        $media = $pet?->publicPetShots()->first() ?? $pet?->primaryPublicPhoto();

        if ($media instanceof Media) {
            $disk = Storage::disk($media->disk);
            $path = $media->getPathRelativeToRoot();

            if ($disk->exists($path)) {
                return $disk->get($path);
            }
        }

        $legacy = $post->getPictureFile();

        return $legacy !== null && is_file($legacy) ? (string) file_get_contents($legacy) : null;
    }
}
