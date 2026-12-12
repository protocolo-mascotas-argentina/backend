<?php

namespace App\Services\Reunions;

use App\Enums\ReunionReactionKind;
use App\Utils\Enums\Species;
use Carbon\CarbonInterface;
use Illuminate\Support\Str;

/**
 * Everything the wall may show about one reunion. Built only from what the
 * pet profile already shows in public: the family's story and thanks, never
 * contact details, the address or exact dates.
 */
final readonly class ReunionCard
{
    /**
     * @param  array<string, int>  $reactions  Count per {@see ReunionReactionKind} value.
     * @param  array<int, string>  $myReactions  Kinds the viewer already left.
     */
    public function __construct(
        public string $type,
        public int $id,
        public string $petName,
        public ?string $caseReference,
        public ?string $speciesLabel,
        public ?string $genderLabel,
        public ?string $photoUrl,
        public ?string $city,
        public ?string $province,
        public ?CarbonInterface $reunitedAt,
        public ?string $sourceLabel,
        public bool $viaMisionMascota,
        public ?string $testimonial,
        public ?string $testimonialAuthor,
        public ?string $story,
        public ?string $acknowledgements,
        public ReunionTimeline $timeline,
        public array $reactions,
        public array $myReactions,
    ) {}

    public function key(): string
    {
        return "{$this->type}-{$this->id}";
    }

    public function reunitedMonth(): ?string
    {
        return $this->reunitedAt?->translatedFormat('F Y');
    }

    public function place(): ?string
    {
        $parts = array_filter([$this->city, $this->province]);

        return $parts === [] ? null : implode(', ', array_unique($parts));
    }

    public function totalReactions(): int
    {
        return array_sum($this->reactions);
    }

    public function storyExcerpt(int $limit = 180): ?string
    {
        return $this->story !== null ? Str::limit($this->story, $limit) : null;
    }

    public function hasLongStory(int $limit = 180): bool
    {
        return $this->story !== null && mb_strlen($this->story) > $limit;
    }

    public function hasStoryToRead(): bool
    {
        return $this->hasLongStory() || $this->acknowledgements !== null;
    }

    public function placeholderEmoji(): string
    {
        return $this->speciesLabel === Species::CAT->label() ? '🐱' : '🐶';
    }

    /**
     * How long it took to publish the case, from the day it happened.
     */
    public function reportDelayText(): ?string
    {
        return match (true) {
            $this->timeline->reportDelayDays === null => null,
            $this->timeline->reportDelayDays === 0 => 'el mismo día',
            default => ReunionTimeline::human($this->timeline->reportDelayDays).' después',
        };
    }

    public function lostForText(): ?string
    {
        return $this->spanText($this->timeline->lostForDays);
    }

    public function fosterText(): ?string
    {
        return $this->spanText($this->timeline->fosterDays);
    }

    public function hasTimings(): bool
    {
        return $this->reportDelayText() !== null || $this->lostForText() !== null || $this->fosterText() !== null;
    }

    private function spanText(?int $days): ?string
    {
        return match (true) {
            $days === null => null,
            $days === 0 => 'menos de un día',
            default => ReunionTimeline::human($days),
        };
    }
}
