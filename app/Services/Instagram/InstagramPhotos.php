<?php

namespace App\Services\Instagram;

use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\SeenPet;
use App\Services\Media\MediaGate;
use Exception;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Encoders\JpegEncoder;
use Intervention\Image\Laravel\Facades\Image;

/**
 * Turns a case's public pet shots into files Instagram accepts and can fetch.
 *
 * The feed only takes JPEGs between 4:5 and 1.91:1, and a phone photo held
 * upright is 3:4, so every photo is framed whole (never cropped, a cut-off
 * head defeats the point) on a 1080x1350 canvas over a blurred copy of itself.
 * The files go on the public disk because Meta downloads them by URL.
 *
 * A framed file is named after its source photo and kept, so the preview,
 * a second look and the publishing job reuse it instead of framing again;
 * a changed photo gets a new name and the old file is pruned.
 *
 * Posters and photos with people are never used: they tend to carry phone
 * numbers. Legacy posts without classified media fall back to their one
 * stored picture, as the comparison thumbnails do.
 */
class InstagramPhotos
{
    public const MAX_PHOTOS = 10;

    /**
     * Key of the one stored picture of a legacy post.
     */
    public const LEGACY_KEY = 'legacy';

    private const WIDTH = 1080;

    private const HEIGHT = 1350;

    private const DIRECTORY = 'instagram';

    /**
     * Bump when the framing changes, so every photo is framed again.
     */
    private const FRAMING_VERSION = 2;

    /**
     * The background is blurred at a tenth of its size and scaled back up:
     * the same soft look, without blurring 1.4 million pixels over and over.
     */
    private const BLUR_SCALE = 10;

    public function __construct(private MediaGate $gate) {}

    /**
     * Local paths of the source photos, best first, keyed by a stable id
     * ("media-12", or "legacy") so a choice made on the preview still names
     * the same photos when the queued job runs.
     *
     * @return array<string, string>
     */
    public function sources(LostPet|FoundPet|SeenPet $post): array
    {
        return array_map(fn (array $photo): string => $photo['path'], $this->photos($post));
    }

    /**
     * Quick pictures for the preview while the framed ones are made: the
     * library's thumbnail, or the legacy picture.
     *
     * @return array<string, string>
     */
    public function thumbnails(LostPet|FoundPet|SeenPet $post): array
    {
        return array_map(fn (array $photo): string => $photo['thumbnail'], $this->photos($post));
    }

    /**
     * The sources a person picked, in the order they left them. Keys that no
     * longer name a usable photo (hidden or deleted since) are dropped; no
     * choice at all means every source.
     *
     * @param  array<string, string>  $sources
     * @param  list<string>|null  $keys
     * @return array<string, string>
     */
    public function select(array $sources, ?array $keys): array
    {
        if ($keys === null) {
            return array_slice($sources, 0, self::MAX_PHOTOS, true);
        }

        $chosen = [];

        foreach (array_unique($keys) as $key) {
            if (isset($sources[$key])) {
                $chosen[$key] = $sources[$key];
            }
        }

        return array_slice($chosen, 0, self::MAX_PHOTOS, true);
    }

    /**
     * Frame each source (or reuse its framed file); returns the public URLs,
     * in order and under the same keys. A photo that cannot be read is left out.
     *
     * @param  array<string, string>  $sources
     * @return array<string, string>
     */
    public function prepare(Pet $pet, array $sources): array
    {
        $urls = [];

        foreach ($sources as $key => $source) {
            $url = $this->frame($pet, (string) $key, $source);

            if ($url !== null) {
                $urls[$key] = $url;
            }
        }

        return $urls;
    }

    /**
     * The framed photo's URL, framing it first when needed.
     */
    public function frame(Pet $pet, string $key, string $source): ?string
    {
        $disk = Storage::disk('public');
        $path = $this->framedPath($pet, $key, $source);

        if (! $disk->exists($path)) {
            try {
                $disk->put($path, $this->render($source));
            } catch (Exception $exception) {
                logger()->warning("Instagram photo could not be prepared: {$exception->getMessage()}", ['path' => $source]);

                return null;
            }
        }

        return $disk->url($path);
    }

    /**
     * The framed photo's URL only if it is already made.
     */
    public function framedUrl(Pet $pet, string $key, string $source): ?string
    {
        $disk = Storage::disk('public');
        $path = $this->framedPath($pet, $key, $source);

        return $disk->exists($path) ? $disk->url($path) : null;
    }

    /**
     * Delete framed files whose photo changed or is no longer offered.
     *
     * @param  array<string, string>  $sources  every current source of the pet
     */
    public function prune(Pet $pet, array $sources): void
    {
        $disk = Storage::disk('public');
        $current = [];

        foreach ($sources as $key => $source) {
            $current[] = $this->framedPath($pet, (string) $key, $source);
        }

        foreach ($disk->files(self::DIRECTORY.'/'.$pet->id) as $file) {
            if (! in_array($file, $current, true)) {
                $disk->delete($file);
            }
        }
    }

    /**
     * @return array<string, array{path: string, thumbnail: string}>
     */
    private function photos(LostPet|FoundPet|SeenPet $post): array
    {
        /** @var Pet $pet */
        $pet = $post->petable;

        if ($pet->hasInvalidPhoto()) {
            return [];
        }

        $photos = [];

        foreach ($pet->publicPetShots()->take(self::MAX_PHOTOS) as $media) {
            foreach (['optimized', ''] as $conversion) {
                $path = $conversion === '' ? $media->getPath() : $media->getPath($conversion);

                if (file_exists($path)) {
                    $photos['media-'.$media->id] = [
                        'path' => $path,
                        'thumbnail' => $this->gate->url($media, $media->hasGeneratedConversion('thumbnail') ? 'thumbnail' : $conversion),
                    ];

                    break;
                }
            }
        }

        if ($photos === [] && $pet->allPhotos()->isEmpty()) {
            $legacy = $post->getPictureFile();

            if ($legacy !== null && file_exists($legacy)) {
                $photos[self::LEGACY_KEY] = ['path' => $legacy, 'thumbnail' => (string) $post->getPictureURL()];
            }
        }

        return $photos;
    }

    /**
     * Named after the source file, its size and date, so a replaced photo
     * never reuses an old frame.
     */
    private function framedPath(Pet $pet, string $key, string $source): string
    {
        $fingerprint = substr(sha1(implode('|', [$source, (string) @filemtime($source), (string) @filesize($source), self::FRAMING_VERSION])), 0, 12);

        return self::DIRECTORY.'/'.$pet->id.'/'.$key.'-'.$fingerprint.'.jpg';
    }

    private function render(string $source): string
    {
        $background = Image::decodePath($source)
            ->cover(intdiv(self::WIDTH, self::BLUR_SCALE), intdiv(self::HEIGHT, self::BLUR_SCALE))
            ->blur(4)
            ->resize(self::WIDTH, self::HEIGHT)
            ->blur(2)
            ->brightness(-25);
        $photo = Image::decodePath($source)->scaleDown(self::WIDTH, self::HEIGHT);

        $background->insert($photo, 0, 0, 'center');

        return (string) $background->encode(new JpegEncoder(quality: 88));
    }
}
