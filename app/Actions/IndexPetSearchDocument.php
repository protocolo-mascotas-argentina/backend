<?php

namespace App\Actions;

use App\Ai\Agents\SearchDocumentNormalizerAgent;
use App\Enums\AiUsageContext;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\PetSearchDocument;
use App\Models\SeenPet;
use App\Services\Ai\AiUsageRecorder;
use App\Services\PhotoSimilarity\VectorCodec;
use App\Services\QuickSearch\PiiRedactor;
use App\Services\QuickSearch\SearchDocumentBuilder;
use App\Services\QuickSearch\TextEmbedder;
use App\Utils\Enums\PostStatus;
use Illuminate\Support\Str;

/**
 * Keeps one pet's "Búsqueda rápida" document in step with its post.
 *
 * Active posts, and expired ones for `biz.quick_search.expired_window_days`,
 * are searchable; anything else loses its document. Pay-once: the description
 * only goes through the normalizer when it changed, and the text is only
 * re-embedded when the written-out document changed. A provider failure
 * leaves the document without a vector, still findable by its filters, and
 * the nightly rebuild tries again.
 */
class IndexPetSearchDocument
{
    public function __construct(
        private SearchDocumentBuilder $builder,
        private TextEmbedder $embedder,
        private PiiRedactor $redactor,
        private AiUsageRecorder $usageRecorder,
    ) {}

    public function execute(int $petId): ?PetSearchDocument
    {
        $pet = Pet::query()
            ->with(['lostPet.location', 'foundPet.location', 'seenPet.location', 'tags'])
            ->find($petId);

        $post = $pet?->getCasePost();

        if ($pet === null || $post === null || ! $this->isSearchable($post)) {
            PetSearchDocument::query()->where('pet_id', $petId)->delete();

            return null;
        }

        $document = PetSearchDocument::query()->firstOrNew(['pet_id' => $pet->getKey()]);

        $description = $this->rawDescription($pet, $post);
        $descriptionHash = $description === '' ? null : hash('sha256', $description);

        if ($descriptionHash !== $document->description_hash || ! $document->exists) {
            [$summary, $marks] = $this->normalize($pet, $description);
            $document->description_hash = $summary === null && $description !== '' ? null : $descriptionHash;
            $document->description_summary = $summary;
            $document->marks = $marks;
        }

        $body = $this->builder->build(
            $post,
            $pet,
            $document->description_summary ?? ($description === '' ? null : Str::limit($description, 600)),
            $document->marks ?? [],
        );

        $document->fill([
            'kind' => $post->kind(),
            'post_id' => $post->getKey(),
            'species' => $pet->species,
            'status' => $post->status,
            'user_id' => $post->user_id,
            'occurred_at' => $post->occurredAt(),
            'lat' => $post->location->lat,
            'lng' => $post->location->lng,
            'body' => $body,
            'body_hash' => hash('sha256', $body),
            'indexed_at' => now(),
        ]);

        if (! $document->hasCurrentVector()) {
            $this->embed($document);
        }

        $document->save();

        return $document;
    }

    public function isSearchable(LostPet|FoundPet|SeenPet $post): bool
    {
        if ($post->status === PostStatus::ACTIVE->value) {
            return true;
        }

        if ($post->status !== PostStatus::EXPIRED->value) {
            return false;
        }

        $expiredAt = $post->getAttribute('expires_at') ?? $post->updated_at;

        return $expiredAt !== null
            && $expiredAt->greaterThanOrEqualTo(now()->subDays((int) config('biz.quick_search.expired_window_days', 90)));
    }

    /**
     * What the family or finder wrote, minus contact details. The post's
     * reserved details are private and never indexed.
     */
    private function rawDescription(Pet $pet, LostPet|FoundPet|SeenPet $post): string
    {
        $parts = array_filter([
            trim((string) $pet->description),
            trim((string) $post->additional_notes),
        ]);

        return $this->redactor->redact(implode("\n", array_unique($parts)));
    }

    /**
     * @return array{0: ?string, 1: array<int, string>}
     */
    private function normalize(Pet $pet, string $description): array
    {
        if ($description === '') {
            return [null, []];
        }

        try {
            $response = (new SearchDocumentNormalizerAgent)->prompt(Str::limit($description, 3000));
            $this->usageRecorder->record(AiUsageContext::SearchIndex, $response, $pet);
            $data = $response->toArray();
        } catch (\Throwable $e) {
            logger()->warning("Search document normalization failed for pet {$pet->getKey()}: ".$e->getMessage());

            return [null, []];
        }

        $summary = trim((string) ($data['summary'] ?? ''));

        $marks = collect((array) ($data['marks'] ?? []))
            ->map(fn ($mark): string => mb_strtolower(trim((string) $mark)))
            ->filter()
            ->unique()
            ->take(10)
            ->values()
            ->all();

        return [$summary === '' ? null : $this->redactor->redact(Str::limit($summary, 400)), $marks];
    }

    private function embed(PetSearchDocument $document): void
    {
        try {
            $vector = $this->embedder->embed($document->body);
        } catch (\Throwable $e) {
            logger()->warning("Search document embedding failed for pet {$document->pet_id}: ".$e->getMessage());

            return;
        }

        $document->fill([
            'model' => $this->embedder->model(),
            'dimensions' => count($vector),
            'vector' => VectorCodec::encode($vector),
            'embedded_hash' => $document->body_hash,
        ]);
    }
}
