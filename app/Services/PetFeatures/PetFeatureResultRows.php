<?php

namespace App\Services\PetFeatures;

use App\Enums\PetPostKind;
use App\Models\Pet;
use App\Models\PetFeature;
use App\Services\Media\MediaGate;
use App\Utils\Enums\PostStatus;
use Illuminate\Support\Collection;

/**
 * Flattens {@see PetFeatureSearch} results into what the staff pages print,
 * so the views never branch on post kinds or reach into models.
 */
class PetFeatureResultRows
{
    public function __construct(private MediaGate $mediaGate) {}

    /**
     * @param  Collection<int, array{pet: Pet, score: float, matched: int, pairs: array<int, array{asked: string, found: PetFeature, similarity: float}>}>  $results
     * @return array<int, array<string, mixed>>
     */
    public function rows(Collection $results): array
    {
        return $results->map(function (array $result): array {
            $pet = $result['pet'];
            $post = $pet->getCasePost();
            $status = PostStatus::tryFrom((string) $post?->status);
            $date = $post?->occurredAt();
            $photo = $pet->primaryPublicPhoto();

            return [
                'pet_id' => $pet->id,
                'reference' => $pet->reference(),
                'name' => $pet->name ?: 'Sin nombre',
                'kind_label' => match ($post?->kind()) {
                    PetPostKind::Lost => 'Perdido',
                    PetPostKind::Found => 'Encontrado',
                    PetPostKind::Seen => 'Avistado',
                    default => 'Sin aviso',
                },
                'status_label' => $status?->label() ?? 'Desconocido',
                'active' => $status === PostStatus::ACTIVE,
                'zone' => collect([$post?->location?->city, $post?->location?->state])->filter()->implode(', ') ?: 'Sin ubicación',
                'date' => $date?->format('d/m/Y'),
                'thumb' => $photo !== null ? $this->mediaGate->url($photo, 'thumb') : null,
                'features_url' => route('admin.pet-features.show', $pet),
                'profile_url' => route('pet.profile', $pet),
                'score' => $result['score'],
                'matched' => $result['matched'],
                'pairs' => array_map(fn (array $pair): array => [
                    'asked' => $pair['asked'],
                    'found' => $pair['found']->text,
                    'region' => $pair['found']->region->label(),
                    'side' => $pair['found']->side?->label(),
                    'status' => $pair['found']->status->label(),
                    'similarity' => (int) round($pair['similarity'] * 100),
                ], $result['pairs']),
            ];
        })->all();
    }
}
