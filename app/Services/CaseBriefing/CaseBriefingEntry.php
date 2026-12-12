<?php

namespace App\Services\CaseBriefing;

use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\MatchCase;
use App\Models\Pet;
use App\Models\PostCheckin;
use App\Models\SeenPet;
use App\Utils\Enums\PostStatus;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * One case as the printed briefing shows it: everything the team needs to tell
 * at a glance where the case stands, already resolved so the sheet does no
 * querying or arithmetic of its own.
 */
final readonly class CaseBriefingEntry
{
    /**
     * @param  Collection<int, MatchCase>  $matchCases
     * @param  array<int, string>  $careFlags
     */
    public function __construct(
        public Pet $pet,
        public LostPet|FoundPet|SeenPet|null $post,
        public ?string $thumbnailUrl,
        public int $similarsCount,
        public int $sightingsCount,
        public Collection $matchCases,
        public ?PostCheckin $lastCheckin,
        public array $careFlags,
        public ?string $lastComment,
        public ?Carbon $lastCommentAt,
    ) {}

    public function reference(): string
    {
        return $this->pet->reference();
    }

    public function name(): string
    {
        return $this->pet->name ?: 'Sin nombre';
    }

    public function kindLabel(): string
    {
        return match (true) {
            $this->post instanceof LostPet => 'Perdido',
            $this->post instanceof FoundPet => 'Encontrado',
            $this->post instanceof SeenPet => 'Avistado',
            default => 'Sin publicación',
        };
    }

    public function occurredLabel(): string
    {
        return match (true) {
            $this->post instanceof LostPet => 'Se perdió',
            $this->post instanceof FoundPet => 'Encontrado',
            $this->post instanceof SeenPet => 'Visto',
            default => 'Fecha',
        };
    }

    public function status(): ?PostStatus
    {
        return PostStatus::tryFrom((string) $this->post?->status);
    }

    public function statusLabel(): string
    {
        return $this->status()?->label() ?? 'Sin estado';
    }

    public function isActive(): bool
    {
        return $this->status() === PostStatus::ACTIVE;
    }

    public function description(): string
    {
        return collect([
            $this->pet->getGenderText(),
            $this->pet->breed,
            $this->sizeLabel(),
            $this->pet->displayColors(),
        ])->filter()->implode(' · ') ?: 'S/D';
    }

    private function sizeLabel(): ?string
    {
        return match ((int) $this->pet->size) {
            1 => 'Mini / Toy',
            2 => 'Pequeño',
            3 => 'Mediano',
            4 => 'Grande',
            5 => 'Gigante',
            default => null,
        };
    }

    /**
     * What the person who published the case wrote about it, flattened to one
     * paragraph so it can be clamped on the sheet.
     */
    public function story(): ?string
    {
        $notes = Str::squish(strip_tags((string) $this->post?->additional_notes));

        return $notes === '' ? null : Str::limit($notes, 700);
    }

    public function occurredAt(): ?Carbon
    {
        return $this->post?->occurredAt();
    }

    public function daysSinceOccurred(): ?int
    {
        return $this->occurredAt() ? (int) $this->occurredAt()->copy()->startOfDay()->diffInDays(today()) : null;
    }

    public function publishedAt(): ?Carbon
    {
        return $this->post?->created_at;
    }

    public function expiresAt(): ?Carbon
    {
        return $this->post instanceof SeenPet ? null : $this->post?->expires_at;
    }

    public function hasExpired(): bool
    {
        return $this->expiresAt()?->isPast() ?? false;
    }

    public function expiryLabel(): ?string
    {
        $expiresAt = $this->expiresAt();

        if ($expiresAt === null) {
            return null;
        }

        $days = (int) today()->diffInDays($expiresAt->copy()->startOfDay(), false);

        return match (true) {
            $days < 0 => 'Venció hace '.abs($days).' d ('.$expiresAt->format('d/m').')',
            $days === 0 => 'Vence hoy',
            default => 'Vence en '.$days.' d ('.$expiresAt->format('d/m').')',
        };
    }

    public function rewardAmount(): ?string
    {
        return $this->post instanceof LostPet || $this->post instanceof FoundPet ? $this->post->rewardDisplayAmount() : null;
    }

    /**
     * Reward and care needs, the things that change how the team treats the
     * case.
     *
     * @return array<int, string>
     */
    public function extras(): array
    {
        return array_values(array_filter([
            $this->rewardAmount() ? 'Recompensa '.$this->rewardAmount() : null,
            ...$this->careFlags,
        ]));
    }

    public function place(): string
    {
        $location = $this->post?->location;

        return collect([$location?->city, $location?->state])->filter()->implode(', ') ?: 'Sin ubicación';
    }

    public function contactName(): ?string
    {
        return trim((string) $this->post?->contact?->fullname) ?: null;
    }

    public function contactPhone(): ?string
    {
        return $this->post?->contact?->mobile;
    }

    public function daysSinceOwnerActivity(): ?int
    {
        return $this->post instanceof LostPet || $this->post instanceof FoundPet ? $this->post->daysSinceLastHeartbeat() : null;
    }

    public function checkinLabel(): ?string
    {
        $checkin = $this->lastCheckin;

        if ($checkin === null) {
            return null;
        }

        $sentAt = $checkin->sent_at?->format('d/m') ?? '—';

        return $checkin->answer !== null
            ? $checkin->answer->label().' ('.($checkin->responded_at?->format('d/m') ?? $sentAt).')'
            : 'Sin respuesta (enviado '.$sentAt.')';
    }

    public function openMatchCasesCount(): int
    {
        return $this->matchCases->filter(fn (MatchCase $matchCase): bool => $matchCase->state->isOpen())->count();
    }

    public function profileUrl(): string
    {
        return route('pet.profile', $this->pet);
    }
}
