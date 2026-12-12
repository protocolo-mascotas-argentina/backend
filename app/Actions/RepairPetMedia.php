<?php

namespace App\Actions;

use App\Models\Pet;
use App\Traits\CollectsPetSourcePhotos;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\Conversions\Conversion;
use Spatie\MediaLibrary\Conversions\ConversionCollection;
use Spatie\MediaLibrary\Conversions\FileManipulator;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Throwable;

class RepairPetMedia
{
    use CollectsPetSourcePhotos;

    public function __construct(
        protected GenerateThumbnail $generateThumbnail,
        protected GenerateXSmallThumbnail $generateXSmallThumbnail,
        protected ApplyMediaWatermark $applyMediaWatermark,
        protected FileManipulator $fileManipulator,
    ) {}

    /**
     * Repair a pet's dangling images without discarding anything:
     * import legacy photos that never reached the media collection, or
     * regenerate any missing conversions on the media it already has.
     */
    public function execute(Pet $pet): bool
    {
        $postModel = $pet->getPostModel();

        if (! $postModel || ! $postModel->token) {
            return false;
        }

        if ($pet->allPhotos()->isEmpty()) {
            return $this->importLegacyPhotos($pet, $postModel->token);
        }

        return $this->regenerateMissingConversions($pet);
    }

    /**
     * Attach the legacy source images to the `photos` collection the same way
     * an uploaded photo is handled (conversions + watermark), then refresh the
     * legacy thumbnails so the post is whole again.
     */
    protected function importLegacyPhotos(Pet $pet, string $token): bool
    {
        $sources = $this->collectSourcePhotos($token);

        if (empty($sources)) {
            return false;
        }

        $added = 0;
        foreach ($sources as $absolutePath) {
            try {
                $media = $pet->addMedia($absolutePath)
                    ->preservingOriginal()
                    ->withCustomProperties(['order' => $added + 1])
                    ->toMediaCollection('photos');

                $this->applyMediaWatermark->execute($media);
                $added++;
            } catch (Throwable $e) {
                logger()->error("Failed to import legacy photo {$absolutePath}: {$e->getMessage()}");
            }
        }

        if ($added === 0) {
            return false;
        }

        $directory = 'public/uploads/'.$token;
        if ($this->generateThumbnail->execute($directory)) {
            $this->generateXSmallThumbnail->execute($directory);
        }

        return true;
    }

    /**
     * Rebuild only the conversions that are missing on existing media,
     * leaving the (already watermarked) originals untouched.
     */
    protected function regenerateMissingConversions(Pet $pet): bool
    {
        $repaired = false;

        foreach ($pet->allPhotos() as $media) {
            if ($this->hasAllConversions($media)) {
                continue;
            }

            try {
                $this->fileManipulator->createDerivedFiles($media, onlyMissing: true);
                $repaired = true;
            } catch (Throwable $e) {
                logger()->error("Failed to regenerate conversions for media {$media->id}: {$e->getMessage()}");
            }
        }

        return $repaired;
    }

    /**
     * Whether every expected conversion file physically exists on disk. The
     * media's `generated_conversions` flag can lie when a file has been lost,
     * so existence is checked the same way Spatie's `onlyMissing` does.
     */
    protected function hasAllConversions(Media $media): bool
    {
        $disk = Storage::disk($media->disk);
        $rootPath = config("filesystems.disks.{$media->disk}.root");

        $conversions = ConversionCollection::createForMedia($media)
            ->filter(fn (Conversion $conversion) => $conversion->shouldBePerformedOn($media->collection_name));

        foreach ($conversions as $conversion) {
            $relativePath = $media->getPath($conversion->getName());

            if ($rootPath) {
                $relativePath = str_replace($rootPath, '', $relativePath);
            }

            if (! $disk->exists($relativePath)) {
                return false;
            }
        }

        return true;
    }
}
