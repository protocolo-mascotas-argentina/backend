<?php

namespace App\Services\PetFeatures;

use App\Models\PetFeature;
use App\Services\PhotoSimilarity\VectorCodec;
use App\Services\QuickSearch\TextEmbedder;
use Illuminate\Support\Collection;

/**
 * Embeds señas particulares one vector per row, in a single provider call.
 * A failure leaves the rows without a vector: the search still finds them by
 * their words, and the next edit or extraction tries again.
 */
class PetFeatureEmbedder
{
    public function __construct(private TextEmbedder $embedder) {}

    /**
     * @param  Collection<int, PetFeature>  $features
     */
    public function embed(Collection $features): void
    {
        $features = $features->values();

        if ($features->isEmpty()) {
            return;
        }

        try {
            $vectors = $this->embedder->embedMany($features->map(fn (PetFeature $feature): string => $feature->embeddingText())->all());
        } catch (\Throwable $e) {
            logger()->warning('Pet feature embedding failed for pets '.$features->pluck('pet_id')->unique()->implode(',').': '.$e->getMessage());

            return;
        }

        $features->each(function (PetFeature $feature, int $index) use ($vectors): void {
            $feature->forceFill([
                'model' => $this->embedder->model(),
                'dimensions' => count($vectors[$index]),
                'vector' => VectorCodec::encode($vectors[$index]),
            ])->save();
        });
    }

    /**
     * Query phrases typed by staff, embedded the same way as the rows.
     *
     * @param  array<int, string>  $phrases
     * @return array<int, array<int, float>>|null null when the provider failed
     */
    public function embedPhrases(array $phrases): ?array
    {
        if ($phrases === []) {
            return [];
        }

        try {
            return $this->embedder->embedMany($phrases);
        } catch (\Throwable $e) {
            logger()->warning('Pet feature query embedding failed: '.$e->getMessage());

            return null;
        }
    }
}
