<?php

namespace App\Actions;

use App\Models\Pet;
use App\Traits\CollectsPetSourcePhotos;
use Throwable;

class RegeneratePetThumbnails
{
    use CollectsPetSourcePhotos;

    public function __construct(
        protected GenerateThumbnail $generateThumbnail,
        protected GenerateXSmallThumbnail $generateXSmallThumbnail,
    ) {}

    /**
     * Rebuild a pet's photos from every source image available on disk
     * (primary and additionals) into the `photos` media collection and
     * regenerate the legacy thumbnails.
     */
    public function execute(Pet $pet): bool
    {
        $postModel = $pet->getPostModel();

        if (! $postModel || ! $postModel->token) {
            return false;
        }

        $token = $postModel->token;
        $sources = $this->collectSourcePhotos($token);

        if (empty($sources)) {
            return false;
        }

        $this->rebuildMediaCollection($pet, $sources);

        $directory = 'public/uploads/'.$token;
        $generated = $this->generateThumbnail->execute($directory);

        if ($generated) {
            $this->generateXSmallThumbnail->execute($directory);
        }

        return $pet->allPhotos()->isNotEmpty();
    }

    /**
     * Import every source photo into the Pet's `photos` collection,
     * discarding any previously generated media first.
     *
     * @param  list<string>  $sources  Absolute paths to source images.
     */
    protected function rebuildMediaCollection(Pet $pet, array $sources): void
    {
        $pet->clearMediaCollection('photos');

        $order = 1;
        foreach ($sources as $absolutePath) {
            try {
                $pet->addMedia($absolutePath)
                    ->preservingOriginal()
                    ->withCustomProperties(['order' => $order])
                    ->toMediaCollection('photos');
                $order++;
            } catch (Throwable $e) {
                logger()->error("Failed to attach source photo {$absolutePath}: {$e->getMessage()}");
            }
        }
    }
}
