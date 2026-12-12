<?php

namespace App\Actions;

use App\Models\QuickSearch;
use App\Models\User;
use App\Services\PhotoSimilarity\VectorCodec;
use App\Services\QuickSearch\PiiRedactor;
use App\Services\QuickSearch\PlaceResolver;
use App\Services\QuickSearch\QueryParser;
use App\Services\QuickSearch\QuickSearchPhotoAnalyzer;
use App\Services\QuickSearch\QuickSearchRanker;
use App\Services\QuickSearch\TextEmbedder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Encoders\JpegEncoder;
use Intervention\Image\Laravel\Facades\Image;

/**
 * Runs one "Búsqueda rápida" end to end, inside the request: redact, parse,
 * embed, geocode, read the optional photo, rank, and store what is needed to
 * rank it again later for free.
 *
 * Nothing here throws on a provider failure. The parser falls back to
 * keywords, a missing query vector drops the text signal, an unreadable photo
 * drops the photo signals; the user always gets results.
 */
class RunQuickSearch
{
    public function __construct(
        private PiiRedactor $redactor,
        private QueryParser $parser,
        private TextEmbedder $embedder,
        private PlaceResolver $places,
        private QuickSearchPhotoAnalyzer $photoAnalyzer,
        private QuickSearchRanker $ranker,
    ) {}

    public function execute(User $user, string $text, ?UploadedFile $image = null): QuickSearch
    {
        $startedAt = microtime(true);
        $redacted = Str::limit($this->redactor->redact($text), 495);

        $search = QuickSearch::create([
            'user_id' => $user->getKey(),
            'query' => $redacted,
            'query_hash' => QueryParser::hash($redacted),
        ]);

        $result = $this->parser->parse($redacted, $search);
        $parsed = $result->parsed;
        $place = $this->places->resolve($parsed->place, $parsed->species);
        $queryVector = $this->queryVector($redacted);

        $search->fill([
            'parsed' => array_merge($parsed->toArray(), ['place' => $this->redactor->place($parsed->place)]),
            'charged' => $result->isCharged(),
            'fallback' => $result->fallback,
            'center_lat' => $place === null ? null : round($place['lat'], 2),
            'center_lng' => $place === null ? null : round($place['lng'], 2),
            'radius_km' => $place['radius_km'] ?? null,
            'place_label' => $this->redactor->place($place['label'] ?? $parsed->place),
            'query_vector' => $queryVector === null ? null : VectorCodec::encode($queryVector),
        ]);

        if ($image !== null) {
            $this->readPhoto($search, $image, $parsed->species);
        }

        $results = $this->ranker->rank($search);

        $search->fill([
            'results' => $results->map(fn (array $result): array => [
                'kind' => $result['document']->kind->value,
                'post_id' => $result['document']->post_id,
                'pet_id' => $result['document']->pet_id,
                'score' => $result['score'],
            ])->all(),
            'results_count' => $results->count(),
            'latency_ms' => (int) round((microtime(true) - $startedAt) * 1000),
        ])->save();

        return $search;
    }

    /**
     * @return array<int, float>|null
     */
    private function queryVector(string $text): ?array
    {
        $key = 'quick_search.vector:'.$this->embedder->model().':'.QueryParser::hash($text);
        $cached = Cache::get($key);

        if (is_array($cached)) {
            return $cached;
        }

        try {
            $vector = $this->embedder->embed($text);
        } catch (\Throwable $e) {
            logger()->warning('Quick search query embedding failed: '.$e->getMessage());

            return null;
        }

        Cache::put($key, $vector, now()->addHours(max(1, (int) config('biz.quick_search.parse_cache_hours', 24))));

        return $vector;
    }

    private function readPhoto(QuickSearch $search, UploadedFile $file, ?string $species): void
    {
        try {
            $image = Image::decode($file);
            $image->scaleDown(width: 1600);
            $encoded = (string) $image->encode(new JpegEncoder(quality: 85));
        } catch (\Throwable $e) {
            logger()->warning("Quick search {$search->getKey()} could not decode its photo: ".$e->getMessage());

            return;
        }

        $path = QuickSearch::directoryFor($search->getKey()).'/photo_'.bin2hex(random_bytes(16)).'.jpg';
        Storage::disk(QuickSearch::DISK)->put($path, $encoded);
        $search->image_path = $path;

        $temp = tempnam(sys_get_temp_dir(), 'quick_search_');

        if ($temp === false) {
            return;
        }

        try {
            file_put_contents($temp, $encoded);
            $search->image_attributes = $this->photoAnalyzer->attributes($search, $temp, $species);
            $vector = $this->photoAnalyzer->vector($search, $temp);
            $search->image_vector = $vector === null ? null : VectorCodec::encode($vector);
        } finally {
            @unlink($temp);
        }
    }
}
