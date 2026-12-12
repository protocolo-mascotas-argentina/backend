<?php

namespace App\Actions;

use App\Ai\Agents\PetPhotoViewAgent;
use App\Enums\AiUsageContext;
use App\Enums\PetPostKind;
use App\Enums\PhotoLookupStatus;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\PetPhotoEmbedding;
use App\Models\PhotoLookup;
use App\Models\SeenPet;
use App\Services\Ai\AiUsageRecorder;
use App\Services\PhotoSimilarity\VectorCodec;
use App\Utils\Enums\Gender;
use App\Utils\Enums\PostStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Ai\Embeddings;
use Laravel\Ai\Files\Image as AiImageFile;

/**
 * Runs one "buscar por foto" search: checks each uploaded photo actually shows
 * an animal, embeds the ones that do, and compares them against the photos
 * {@see EmbedPetPhotos} already embedded for active posts.
 *
 * Species and gender are hard filters (a pet whose gender nobody determined
 * still qualifies; a search that does not know the sex skips that filter),
 * and the searcher's own posts are left out. Each post is
 * scored by its best photo pair; only those reaching `min_score` are kept.
 * The matched photo is never recorded, since it may be a restricted one: the
 * page shows the post's public picture instead.
 */
class RunPhotoLookup
{
    public function __construct(private AiUsageRecorder $usageRecorder) {}

    public function execute(PhotoLookup $lookup): PhotoLookup
    {
        $lookup->update(['status' => PhotoLookupStatus::Running]);

        $files = [];

        try {
            $visible = [];
            $labelErrors = 0;

            foreach ($lookup->images as $relativePath) {
                $path = $this->materialize($relativePath);

                if ($path === null) {
                    continue;
                }

                $files[] = $path;
                $isVisible = $this->showsAnimal($lookup, $path);

                if ($isVisible === null) {
                    $labelErrors++;

                    continue;
                }

                if ($isVisible) {
                    $visible[] = $path;
                }
            }

            if ($visible === []) {
                return $this->finish(
                    $lookup,
                    $labelErrors > 0 ? PhotoLookupStatus::Failed : PhotoLookupStatus::NoPetVisible,
                    error: $labelErrors > 0 ? 'No se pudieron analizar las fotos.' : null,
                );
            }

            $vectors = $this->embed($visible);
        } catch (\Throwable $e) {
            logger()->warning("Photo lookup {$lookup->getKey()} failed: ".$e->getMessage());

            return $this->finish($lookup, PhotoLookupStatus::Failed, error: $e->getMessage());
        } finally {
            foreach ($files as $path) {
                @unlink($path);
            }
        }

        if ($vectors === []) {
            return $this->finish($lookup, PhotoLookupStatus::Failed, error: 'El proveedor no devolvió embeddings.');
        }

        $results = $this->search($lookup, $vectors);

        return $this->finish($lookup, PhotoLookupStatus::Completed, $results, count($vectors));
    }

    /**
     * @param  array<int, array<int, float>>  $vectors
     * @return array<int, array{kind: string, post_id: int, pet_id: int, score: float}>
     */
    private function search(PhotoLookup $lookup, array $vectors): array
    {
        $minScore = (float) config('biz.photo_lookup.min_score', 0.70);
        $maxResults = max(1, (int) config('biz.photo_lookup.max_results', 12));
        $bestByPet = [];

        $this->corpus($lookup)
            ->select(['id', 'pet_id', 'vector'])
            ->lazyById(500)
            ->each(function (PetPhotoEmbedding $embedding) use ($vectors, &$bestByPet): void {
                $candidate = $embedding->vectorValues();

                foreach ($vectors as $vector) {
                    $score = VectorCodec::cosine($vector, $candidate);

                    if ($score > ($bestByPet[$embedding->pet_id] ?? -1.0)) {
                        $bestByPet[$embedding->pet_id] = $score;
                    }
                }
            });

        $bestByPet = array_filter($bestByPet, fn (float $score): bool => $score >= $minScore);
        arsort($bestByPet);

        $results = [];

        $pets = Pet::query()
            ->whereIn('id', array_keys($bestByPet))
            ->with(['lostPet', 'foundPet', 'seenPet'])
            ->get()
            ->keyBy('id');

        foreach ($bestByPet as $petId => $score) {
            $post = $pets->get($petId)?->getCasePost();

            if ($post === null || ! $this->isListable($post, $lookup)) {
                continue;
            }

            $results[] = [
                'kind' => $post->kind()->value,
                'post_id' => $post->getKey(),
                'pet_id' => $petId,
                'score' => round($score, 4),
            ];

            if (count($results) >= $maxResults) {
                break;
            }
        }

        return $results;
    }

    /**
     * Embedded photos of pets of the same species and a compatible gender that
     * have an active post somebody else published.
     *
     * @return Builder<PetPhotoEmbedding>
     */
    private function corpus(PhotoLookup $lookup): Builder
    {
        $userId = $lookup->user_id;

        return PetPhotoEmbedding::query()
            ->where('model', (string) config('biz.photo_similarity.embedding_model'))
            ->where('pet_visible', true)
            ->whereNotNull('vector')
            ->whereHas('pet', function (Builder $pet) use ($lookup, $userId): void {
                $pet->where('species', $lookup->species->value)
                    ->when($lookup->gender !== Gender::UNDETERMINED, fn (Builder $pet): Builder => $pet
                        ->where(function (Builder $gender) use ($lookup): void {
                            $gender->whereIn('gender', [$lookup->gender->value, Gender::UNDETERMINED->value])
                                ->orWhereNull('gender');
                        }))
                    ->where(function (Builder $posts) use ($userId): void {
                        foreach (PetPostKind::cases() as $kind) {
                            $posts->orWhereHas($kind->value.'Pet', fn (Builder $post): Builder => $post
                                ->where('status', PostStatus::ACTIVE->value)
                                ->where(fn (Builder $owner): Builder => $owner->whereNull('user_id')->orWhere('user_id', '!=', $userId)));
                        }
                    });
            });
    }

    private function isListable(LostPet|FoundPet|SeenPet $post, PhotoLookup $lookup): bool
    {
        return $post->status === PostStatus::ACTIVE->value
            && ($post->user_id === null || (int) $post->user_id !== (int) $lookup->user_id);
    }

    /**
     * @return bool|null null when the vision call failed
     */
    private function showsAnimal(PhotoLookup $lookup, string $path): ?bool
    {
        try {
            $response = (new PetPhotoViewAgent)->prompt('Clasificá esta foto.', [AiImageFile::fromPath($path)]);

            $this->usageRecorder->record(AiUsageContext::PhotoLookup, $response, $lookup);

            return (bool) ($response->toArray()['pet_visible'] ?? false);
        } catch (\Throwable $e) {
            logger()->warning("Photo lookup {$lookup->getKey()} labelling failed: ".$e->getMessage());

            return null;
        }
    }

    /**
     * @param  array<int, string>  $paths
     * @return array<int, array<int, float>>
     */
    private function embed(array $paths): array
    {
        $response = Embeddings::for(array_map(fn (string $path): AiImageFile => AiImageFile::fromPath($path), $paths))
            ->dimensions((int) config('biz.photo_similarity.embedding_dimensions', 768))
            ->timeout((int) config('biz.photo_similarity.embedding_timeout', 60))
            ->generate((string) config('biz.photo_similarity.embedding_provider'), (string) config('biz.photo_similarity.embedding_model'));

        return collect($response->embeddings)
            ->filter(fn (array $vector): bool => $vector !== [])
            ->map(fn (array $vector): array => VectorCodec::normalize($vector))
            ->values()
            ->all();
    }

    /**
     * @param  array<int, array{kind: string, post_id: int, pet_id: int, score: float}>  $results
     */
    private function finish(PhotoLookup $lookup, PhotoLookupStatus $status, array $results = [], int $embedded = 0, ?string $error = null): PhotoLookup
    {
        $lookup->update([
            'status' => $status,
            'results' => $results,
            'results_count' => count($results),
            'images_embedded' => $embedded,
            'error' => $error === null ? null : Str::limit($error, 1000),
            'completed_at' => now(),
        ]);

        return $lookup;
    }

    private function materialize(string $relativePath): ?string
    {
        $disk = Storage::disk(PhotoLookup::DISK);

        if (! $disk->exists($relativePath)) {
            return null;
        }

        $temp = tempnam(sys_get_temp_dir(), 'photo_lookup_');

        if ($temp === false) {
            return null;
        }

        file_put_contents($temp, $disk->get($relativePath));

        return $temp;
    }
}
