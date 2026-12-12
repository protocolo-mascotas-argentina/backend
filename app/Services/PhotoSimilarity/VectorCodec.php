<?php

namespace App\Services\PhotoSimilarity;

/**
 * Packs embedding vectors into compact float32 blobs and compares them.
 *
 * Vectors are L2-normalised before packing, so cosine similarity between two
 * stored vectors is a plain dot product. Truncated (Matryoshka) embeddings come
 * back from the provider un-normalised, which is why this happens here.
 */
final class VectorCodec
{
    /**
     * @param  array<int, float|int>  $values
     */
    public static function encode(array $values): string
    {
        return pack('g*', ...self::normalize($values));
    }

    /**
     * @return array<int, float>
     */
    public static function decode(string $blob): array
    {
        return array_values(unpack('g*', $blob) ?: []);
    }

    /**
     * Cosine similarity of two already-normalised vectors, in [-1, 1].
     *
     * @param  array<int, float>  $a
     * @param  array<int, float>  $b
     */
    public static function cosine(array $a, array $b): float
    {
        $length = min(count($a), count($b));
        $dot = 0.0;

        for ($i = 0; $i < $length; $i++) {
            $dot += $a[$i] * $b[$i];
        }

        return max(-1.0, min(1.0, $dot));
    }

    /**
     * @param  array<int, float|int>  $values
     * @return array<int, float>
     */
    public static function normalize(array $values): array
    {
        $norm = sqrt(array_sum(array_map(fn ($value): float => $value * $value, $values)));

        if ($norm == 0.0) {
            return array_map('floatval', array_values($values));
        }

        return array_map(fn ($value): float => $value / $norm, array_values($values));
    }
}
