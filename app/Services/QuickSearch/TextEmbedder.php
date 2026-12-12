<?php

namespace App\Services\QuickSearch;

use App\Services\PhotoSimilarity\VectorCodec;
use Laravel\Ai\Embeddings;

/**
 * Embeds Spanish text with the same model the photo similarity uses, so search
 * documents and photos share one vector space and one provider.
 */
class TextEmbedder
{
    public function model(): string
    {
        return (string) config('biz.photo_similarity.embedding_model');
    }

    /**
     * @return array<int, float> normalised vector
     *
     * @throws \RuntimeException when the provider returns nothing
     */
    public function embed(string $text): array
    {
        return $this->embedMany([$text])[0];
    }

    /**
     * One provider call for several texts, vectors returned in the same order.
     *
     * @param  array<int, string>  $texts
     * @return array<int, array<int, float>> normalised vectors
     *
     * @throws \RuntimeException when the provider returns fewer vectors than texts
     */
    public function embedMany(array $texts): array
    {
        $texts = array_values($texts);

        if ($texts === []) {
            return [];
        }

        $response = Embeddings::for($texts)
            ->dimensions((int) config('biz.photo_similarity.embedding_dimensions', 768))
            ->timeout((int) config('biz.photo_similarity.embedding_timeout', 60))
            ->generate((string) config('biz.photo_similarity.embedding_provider'), $this->model());

        $vectors = [];

        foreach ($texts as $index => $text) {
            $vector = $response->embeddings[$index] ?? [];

            if ($vector === []) {
                throw new \RuntimeException('El proveedor no devolvió embeddings.');
            }

            $vectors[] = VectorCodec::normalize($vector);
        }

        return $vectors;
    }
}
