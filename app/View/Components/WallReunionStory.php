<?php

namespace App\View\Components;

use App\Models\ReunitedPet;
use App\Services\Community\CaseHelpers;
use Carbon\CarbonInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;

/**
 * One bubble of the "reencuentros de esta semana" row on the wall. Shares the
 * photo, name and area logic of the wall tile, and carries the reunion story
 * as data attributes so the story viewer opens without a round trip.
 */
class WallReunionStory extends PetWallTile
{
    public const STORY_LIMIT = 600;

    public function reunitedAt(): ?CarbonInterface
    {
        $date = $this->post->getAttribute('reunited_at');

        return $date instanceof CarbonInterface ? $date : null;
    }

    /**
     * "hoy", "ayer" or the weekday: everything in this row happened this week.
     */
    public function reunitedLabel(): string
    {
        $date = $this->reunitedAt();

        return match (true) {
            $date === null => '',
            $date->isToday() => 'hoy',
            $date->isYesterday() => 'ayer',
            default => 'el '.$date->translatedFormat('l'),
        };
    }

    /**
     * Whole days between the post's event (lost, found or seen) and the reunion.
     */
    public function daysApart(): ?int
    {
        $from = $this->post->occurredAt();
        $to = $this->reunitedAt();

        if ($from === null || $to === null) {
            return null;
        }

        $days = (int) $from->copy()->startOfDay()->diffInDays($to->copy()->startOfDay(), false);

        return $days >= 0 ? $days : null;
    }

    /**
     * The one line that keeps the people still searching going.
     */
    public function headline(): string
    {
        $days = $this->daysApart();

        if ($days === 0) {
            return 'Volvió a casa el mismo día';
        }

        if ($days === null || $this->kind() === 'seen') {
            return 'Volvió a casa';
        }

        $span = $days === 1 ? '1 día' : $days.' días';

        return match ($this->kind()) {
            'found' => "Volvió con su familia tras {$span} en tránsito",
            default => "Volvió a casa tras {$span} de búsqueda",
        };
    }

    public function story(): string
    {
        $story = trim((string) $this->reunion()?->story);

        if ($story !== '') {
            return Str::limit($story, self::STORY_LIMIT);
        }

        if ($this->reunion()?->source === 'mision_mascota') {
            return 'Se reencontró gracias a una coincidencia que la comunidad detectó y validó en Misión Mascota.';
        }

        return '';
    }

    public function hasFullStory(): bool
    {
        return mb_strlen(trim((string) $this->reunion()?->story)) > self::STORY_LIMIT
            || trim((string) $this->reunion()?->acknowledgements) !== '';
    }

    /**
     * Only quoted when the family agreed to share it.
     */
    public function testimonial(): string
    {
        $reunion = $this->reunion();

        if (! $reunion?->testimonial_consent) {
            return '';
        }

        return Str::limit(trim((string) $reunion->testimonial), self::STORY_LIMIT);
    }

    public function testimonialAuthor(): string
    {
        $author = trim((string) $this->reunion()?->testimonial_author);

        return $author !== '' ? $author : 'Una familia';
    }

    /**
     * How many people helped on the case; see {@see CaseHelpers}.
     */
    public function helpersCount(): int
    {
        return (int) ($this->post->getAttribute('_helpers')['count'] ?? 0);
    }

    /**
     * @return list<array{avatar:string, username:string}>
     */
    public function helperFaces(): array
    {
        return $this->post->getAttribute('_helpers')['faces'] ?? [];
    }

    public function storyUrl(): string
    {
        return $this->profileUrl().'#reencuentro';
    }

    public function displayName(): string
    {
        return $this->name() ?? 'MMN '.$this->mmn();
    }

    public function altText(): string
    {
        return 'Reencuentro: '.$this->displayName().' — '.$this->headline();
    }

    private function reunion(): ?ReunitedPet
    {
        $reunion = $this->post->getRelationValue('reunitedPet');

        return $reunion instanceof ReunitedPet ? $reunion : null;
    }

    public function render(): View
    {
        return view('components.wall-reunion-story');
    }
}
