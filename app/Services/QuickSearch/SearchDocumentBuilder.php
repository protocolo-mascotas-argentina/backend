<?php

namespace App\Services\QuickSearch;

use App\Enums\PetPostKind;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\SeenPet;
use App\Utils\Enums\Collar;
use App\Utils\Enums\IdTag;
use App\Utils\Enums\Neutered;

/**
 * Writes one case out as the plain Spanish text a person would type to find
 * it. Deterministic and free: only the free-text description goes through a
 * model, and that happens before, in the indexer.
 *
 * Never includes contact data, the post's reserved details or, on lost and
 * found posts, the accessory details kept for verifying the owner.
 */
class SearchDocumentBuilder
{
    public function __construct(
        private QuickSearchVocabulary $vocabulary,
        private PiiRedactor $redactor,
    ) {}

    /**
     * @param  array<int, string>  $marks
     */
    public function build(LostPet|FoundPet|SeenPet $post, Pet $pet, ?string $description, array $marks): string
    {
        $female = $pet->gender === 'F';
        $species = $this->vocabulary->species($pet->species) ?? 'mascota';

        if ($female && $species !== 'mascota') {
            $species = $species === 'perro' ? 'perra' : 'gata';
        }

        $lines = [ucfirst($species).' '.$this->kindWord($post->kind(), $female).'.'];

        $traits = array_filter([
            $this->vocabulary->gender($pet->gender),
            $pet->breed ? 'raza '.mb_strtolower(trim((string) $pet->breed)) : null,
            $this->vocabulary->size($pet->size),
            $this->vocabulary->coatLength($pet->coat_length),
        ]);

        if ($traits !== []) {
            $lines[] = ucfirst(implode(', ', $traits)).'.';
        }

        $colors = array_values(array_unique(array_filter(array_map(
            fn (?string $hex): ?string => $this->vocabulary->color($hex),
            [$pet->coat_color_1, $pet->coat_color_2, $pet->coat_color_3]
        ))));

        if ($colors !== []) {
            $lines[] = 'Color de pelaje: '.implode(', ', $colors).'.';
        }

        $looks = array_filter([
            $this->vocabulary->coatPattern($pet->coat_pattern),
            $this->vocabulary->eyes($pet->eyes_color, $pet->eyes_color_2),
            $this->vocabulary->ears($pet->ear_type),
            $this->vocabulary->tail($pet->tail_type),
        ]);

        if ($looks !== []) {
            $lines[] = ucfirst(implode(', ', $looks)).'.';
        }

        $pet->viewedThrough($post);

        $extras = array_filter([
            $this->collar($pet),
            $this->described($pet->publicCollarDescription(), 'collar'),
            $pet->idtag === IdTag::YES->value ? 'con chapita identificatoria' : null,
            $pet->idtag === IdTag::YES->value ? $this->described($pet->publicIdtagDescription(), 'chapita') : null,
            $pet->is_neutered === Neutered::YES->value ? 'castrado' : null,
            $pet->name && $post->kind() === PetPostKind::Lost ? 'se llama '.trim((string) $pet->name) : null,
        ]);

        if ($extras !== []) {
            $lines[] = ucfirst(implode(', ', $extras)).'.';
        }

        $tags = array_map(fn ($name): string => $this->vocabulary->tag((string) $name), $pet->publicTagNames());
        $allMarks = array_values(array_unique(array_merge($marks, $tags)));

        if ($allMarks !== []) {
            $lines[] = 'Señas: '.implode(', ', $allMarks).'.';
        }

        $place = array_filter([$post->location->zone, $post->location->city, $post->location->state]);

        if ($place !== []) {
            $lines[] = 'Zona: '.implode(', ', array_unique($place)).'.';
        }

        $date = $post->occurredAt();

        if ($date !== null) {
            $lines[] = 'Fecha: '.$date->translatedFormat('j \d\e F \d\e Y').'.';
        }

        if ($description !== null && $description !== '') {
            $lines[] = $description;
        }

        return implode("\n", $lines);
    }

    private function kindWord(PetPostKind $kind, bool $female): string
    {
        $word = match ($kind) {
            PetPostKind::Lost => 'perdido',
            PetPostKind::Found => 'encontrado',
            PetPostKind::Seen => 'avistado',
        };

        return $female ? substr($word, 0, -1).'a' : $word;
    }

    /**
     * What the family wrote about an accessory ("de cuero con tachas"), minus
     * any phone or email engraved on it.
     */
    private function described(?string $description, string $accessory): ?string
    {
        $text = trim($this->redactor->redact((string) $description));

        return $text === '' ? null : $accessory.': '.mb_strtolower(mb_substr($text, 0, 120));
    }

    private function collar(Pet $pet): ?string
    {
        return match ($pet->collar) {
            Collar::YES->value => trim('con collar '.($this->vocabulary->color($pet->publicCollarColor()) ?? '')),
            Collar::NO->value => 'sin collar',
            default => null,
        };
    }
}
