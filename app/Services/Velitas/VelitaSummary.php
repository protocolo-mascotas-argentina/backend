<?php

namespace App\Services\Velitas;

use App\Enums\VelitaVerdict;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\PostVelita;
use App\Utils\Enums\PostStatus;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * The velitas of one post as one viewer sees them, built by {@see Velitas::summary()}.
 */
final readonly class VelitaSummary
{
    /**
     * The total only shows from this many on: a lone "1 velita" reads sad.
     */
    public const TOTAL_SHOWN_FROM = 2;

    /**
     * @param  Collection<int, PostVelita>  $lit
     */
    public function __construct(
        public LostPet|FoundPet $post,
        public Collection $lit,
        public int $total,
        public VelitaVerdict $verdict,
        public bool $canManage,
        public ?Carbon $nextLightAt,
        public int $networkLit = 0,
        public int $networkTotal = 0,
    ) {}

    /**
     * Network velitas (mm-mobile docs/spread.md): phones that passed the case
     * hand to hand. Everyone sees the burning ones on an active case; the
     * family also how far it went in all; a reunited case keeps the total.
     */
    public function shouldShowNetwork(): bool
    {
        if ($this->isReunited()) {
            return $this->networkTotal > 0;
        }

        if (! $this->isActive()) {
            return false;
        }

        return $this->networkLit > 0 || ($this->canManage && $this->networkTotal > 0);
    }

    public function canLight(): bool
    {
        return $this->verdict === VelitaVerdict::Allowed;
    }

    public function litCount(): int
    {
        return $this->lit->count();
    }

    public function isActive(): bool
    {
        return $this->post->status === PostStatus::ACTIVE->value;
    }

    public function isReunited(): bool
    {
        return $this->post->status === PostStatus::REUNITED->value;
    }

    /**
     * Strangers see velitas only while the case is active; the family also on
     * an expired post, where lighting one renews it.
     */
    public function shouldShowFlames(): bool
    {
        return $this->isActive() && $this->litCount() > 0;
    }

    public function shouldShowCard(): bool
    {
        if ($this->shouldShowNetwork()) {
            return true;
        }

        if ($this->verdict === VelitaVerdict::Disabled) {
            return false;
        }

        if ($this->isReunited()) {
            return $this->total > 0;
        }

        if ($this->canManage) {
            return in_array($this->post->status, [PostStatus::ACTIVE->value, PostStatus::EXPIRED->value], true);
        }

        return $this->shouldShowFlames();
    }

    public function showsTotal(): bool
    {
        return $this->total >= self::TOTAL_SHOWN_FROM;
    }

    public function petName(): string
    {
        $name = trim((string) $this->post->pet_name);

        return $name !== '' && mb_strtolower($name) !== 'sin nombre' ? $name : 'tu mascota';
    }

    /**
     * Height of each lit velita, 0–100, so the row melts as the hours pass.
     *
     * @return array<int, int>
     */
    public function heights(int $max): array
    {
        return $this->lit
            ->take($max)
            ->map(fn (PostVelita $velita): int => (int) round(25 + 75 * $velita->remainingFraction()))
            ->values()
            ->all();
    }

    public function lastLitAt(): ?Carbon
    {
        return $this->lit->max('lit_at');
    }
}
