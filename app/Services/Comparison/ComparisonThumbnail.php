<?php

namespace App\Services\Comparison;

use App\Actions\GenerateComparisonThumbnail;
use App\Models\PetComparison;
use App\Models\PetSightseeing;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Encoders\JpegEncoder;
use Throwable;

/**
 * The composite picture of a coincidence, cached on disk.
 *
 * The filename carries the moment the comparison last changed, so a re-scored
 * or re-run coincidence gets a brand new url: chat apps and scrapers cache
 * previews by url and would otherwise keep showing the old picture forever.
 * Superseded files are dropped as soon as the new one is written. A photo
 * swapped on either post without touching the comparison row keeps the cached
 * picture until the engine touches it again; {@see self::forget()} forces it.
 *
 * A scraper has to be able to fetch it as a plain file, which is why it lives
 * on the public disk and not behind a generating route.
 */
class ComparisonThumbnail
{
    private const DIRECTORY = 'comparisons';

    /**
     * Sightings share the numbering space of nothing else, so they get a
     * directory of their own: MMS 12 and MMA 12 are different pictures.
     */
    private const SIGHTINGS_DIRECTORY = 'sightings';

    /**
     * Bumped whenever the picture itself is redesigned: every cached file from
     * the previous design is superseded at once, without touching the rows.
     */
    private const VERSION = 2;

    public function __construct(private readonly GenerateComparisonThumbnail $generator) {}

    /**
     * The absolute url of the picture, generating it if it is missing or stale.
     * Null when it could not be built: callers fall back to their own image.
     */
    public function url(PetComparison|PetSightseeing $petComparison): ?string
    {
        $path = $this->path($petComparison);

        if (! $this->disk()->exists($path) && ! $this->generate($petComparison)) {
            return null;
        }

        return asset('storage/'.$path);
    }

    /**
     * Build the picture and store it, overwriting whatever was cached.
     */
    public function generate(PetComparison|PetSightseeing $petComparison): bool
    {
        try {
            $image = $this->generator->execute($petComparison);

            $path = $this->path($petComparison);

            $this->disk()->put(
                $path,
                (string) $image->encode(new JpegEncoder(quality: 85, progressive: true))
            );

            $this->forgetSuperseded($petComparison, $path);

            return true;
        } catch (Throwable $e) {
            logger()->error("Comparison thumbnail generation failed: {$e->getMessage()}", [
                'pet_comparison_id' => $petComparison->id,
            ]);

            return false;
        }
    }

    /**
     * Whether the current picture of this coincidence is already on disk.
     */
    public function exists(PetComparison|PetSightseeing $petComparison): bool
    {
        return $this->disk()->exists($this->path($petComparison));
    }

    /**
     * Drop every cached picture of this coincidence, current one included.
     */
    public function forget(PetComparison|PetSightseeing $petComparison): void
    {
        $this->disk()->delete($this->cachedFiles($petComparison));
    }

    public function path(PetComparison|PetSightseeing $petComparison): string
    {
        return $this->directory($petComparison).'/'.$petComparison->id
            .'-'.($petComparison->updated_at?->getTimestamp() ?? 0)
            .'-v'.self::VERSION.'.jpg';
    }

    private function forgetSuperseded(PetComparison|PetSightseeing $petComparison, string $keep): void
    {
        $stale = array_values(array_diff($this->cachedFiles($petComparison), [$keep]));

        if ($stale !== []) {
            $this->disk()->delete($stale);
        }
    }

    /**
     * @return array<int, string>
     */
    private function cachedFiles(PetComparison|PetSightseeing $petComparison): array
    {
        return array_values(array_filter(
            $this->disk()->files($this->directory($petComparison)),
            fn (string $file): bool => preg_match('#/'.$petComparison->id.'-\d+(-v\d+)?\.jpg$#', $file) === 1
        ));
    }

    private function directory(PetComparison|PetSightseeing $pair): string
    {
        return $pair instanceof PetSightseeing ? self::SIGHTINGS_DIRECTORY : self::DIRECTORY;
    }

    private function disk(): Filesystem
    {
        return Storage::disk('public');
    }
}
