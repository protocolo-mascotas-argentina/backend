<?php

namespace App\Actions;

use App\Ai\Agents\PetPhotoViewAgent;
use App\Enums\AiUsageContext;
use App\Enums\MediaCategory;
use App\Enums\PhotoView;
use App\Models\Pet;
use App\Models\PetPhotoEmbedding;
use App\Services\Ai\AiUsageRecorder;
use App\Services\Media\MediaClassification;
use App\Services\PhotoSimilarity\VectorCodec;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Laravel\Ai\Embeddings;
use Laravel\Ai\Files\Image as AiImageFile;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Makes sure every photo of a pet that actually shows the animal has an image
 * embedding and an angle label for the configured model.
 *
 * Idempotent and pay-once: photos already handled for the model are skipped,
 * including those the vision check rejected. Only images classified as
 * {@see MediaCategory::PetPhoto} are considered, whatever their visibility —
 * vectors never leave the server, so restricted photos are safe to embed.
 */
class EmbedPetPhotos
{
    /**
     * Photos given a vector by this instance, across calls.
     */
    private int $embeddedCount = 0;

    /**
     * Provider or file errors met by this instance, across calls.
     *
     * @var array<int, string>
     */
    private array $errors = [];

    public function __construct(private AiUsageRecorder $usageRecorder) {}

    /**
     * What this instance did so far, for the caller to report.
     *
     * @return array{embedded: int, errors: array<int, string>}
     */
    public function report(): array
    {
        return ['embedded' => $this->embeddedCount, 'errors' => array_values(array_unique($this->errors))];
    }

    /**
     * @return Collection<int, PetPhotoEmbedding> embeddings that carry a vector
     */
    public function execute(Pet $pet): Collection
    {
        $model = (string) config('biz.photo_similarity.embedding_model');
        $photos = $this->eligiblePhotos($pet);

        if ($photos->isEmpty()) {
            return collect();
        }

        $known = PetPhotoEmbedding::query()
            ->where('model', $model)
            ->whereIn('media_id', $photos->map(fn (Media $media): int => $media->getKey())->all())
            ->get()
            ->keyBy('media_id');

        $pending = $photos->reject(fn (Media $media): bool => $known->has($media->getKey()));

        if ($pending->isNotEmpty()) {
            $known = $known->merge($this->embedPending($pet, $pending->values(), $model)->keyBy('media_id'));
        }

        return $known
            ->filter(fn (PetPhotoEmbedding $embedding): bool => $embedding->hasVector())
            ->values();
    }

    /**
     * @return Collection<int, Media>
     */
    private function eligiblePhotos(Pet $pet): Collection
    {
        if ($pet->hasInvalidPhoto()) {
            return collect();
        }

        return $pet->allPhotos()
            ->filter(fn (Media $media): bool => MediaClassification::for($media)->category === MediaCategory::PetPhoto)
            ->take(max(1, (int) config('biz.photo_similarity.max_photos_per_pet', 4)))
            ->values()
            ->toBase();
    }

    /**
     * @param  Collection<int, Media>  $pending
     * @return Collection<int, PetPhotoEmbedding>
     */
    private function embedPending(Pet $pet, Collection $pending, string $model): Collection
    {
        $files = [];
        $stored = collect();

        try {
            $visible = [];

            foreach ($pending as $media) {
                $path = $this->materialize($media);

                if ($path === null) {
                    continue;
                }

                $files[] = $path;
                $label = $this->labelView($pet, $path);

                if ($label === null) {
                    continue;
                }

                if (! $label['pet_visible']) {
                    $stored->push($this->store($pet, $media, $model, $label));

                    continue;
                }

                $visible[] = ['media' => $media, 'path' => $path, 'label' => $label];
            }

            if ($visible === []) {
                return $stored;
            }

            $response = Embeddings::for(array_map(
                fn (array $item): AiImageFile => AiImageFile::fromPath($item['path']),
                $visible
            ))
                ->dimensions((int) config('biz.photo_similarity.embedding_dimensions', 768))
                ->timeout((int) config('biz.photo_similarity.embedding_timeout', 60))
                ->generate((string) config('biz.photo_similarity.embedding_provider'), $model);

            $tokensEach = intdiv($response->usage->inputTokens, count($visible));

            foreach ($visible as $index => $item) {
                $vector = $response->embeddings[$index] ?? null;

                if (! is_array($vector) || $vector === []) {
                    continue;
                }

                $stored->push($this->store($pet, $item['media'], $model, $item['label'], $vector, $tokensEach));
                $this->embeddedCount++;
            }
        } catch (\Throwable $e) {
            logger()->warning("Photo embedding failed for pet {$pet->getKey()}: ".$e->getMessage());
            $this->errors[] = 'Embeddings: '.$e->getMessage();
        } finally {
            foreach ($files as $path) {
                @unlink($path);
            }
        }

        return $stored;
    }

    /**
     * @return array{pet_visible: bool, view: ?PhotoView, confidence: int}|null null when the vision call failed
     */
    private function labelView(Pet $pet, string $path): ?array
    {
        try {
            $response = (new PetPhotoViewAgent)->prompt(
                'Clasificá esta foto.',
                [AiImageFile::fromPath($path)],
            );

            $this->usageRecorder->record(AiUsageContext::PhotoSimilarity, $response, $pet);

            $data = $response->toArray();
        } catch (\Throwable $e) {
            logger()->warning("Photo view labelling failed for pet {$pet->getKey()}: ".$e->getMessage());
            $this->errors[] = 'Etiquetado de ángulo: '.$e->getMessage();

            return null;
        }

        return [
            'pet_visible' => (bool) ($data['pet_visible'] ?? false),
            'view' => PhotoView::tryFrom((string) ($data['view'] ?? '')),
            'confidence' => max(0, min(10, (int) ($data['confidence'] ?? 0))),
        ];
    }

    /**
     * @param  array{pet_visible: bool, view: ?PhotoView, confidence: int}  $label
     * @param  array<int, float>|null  $vector
     */
    private function store(Pet $pet, Media $media, string $model, array $label, ?array $vector = null, int $tokens = 0): PetPhotoEmbedding
    {
        return PetPhotoEmbedding::updateOrCreate(
            ['media_id' => $media->getKey(), 'model' => $model],
            [
                'pet_id' => $pet->getKey(),
                'view' => $label['view'],
                'view_confidence' => $label['confidence'],
                'pet_visible' => $label['pet_visible'],
                'dimensions' => $vector === null ? null : count($vector),
                'vector' => $vector === null ? null : VectorCodec::encode($vector),
                'tokens' => $tokens,
            ]
        );
    }

    /**
     * Copy the original file to a local temp path, whichever disk holds it.
     */
    private function materialize(Media $media): ?string
    {
        $source = Storage::disk($media->disk)->readStream($media->getPathRelativeToRoot());

        if ($source === null) {
            return null;
        }

        $temp = tempnam(sys_get_temp_dir(), 'photo_sim_');

        if ($temp === false) {
            fclose($source);

            return null;
        }

        $destination = fopen($temp, 'wb');
        stream_copy_to_stream($source, $destination);
        fclose($source);
        fclose($destination);

        return $temp;
    }
}
