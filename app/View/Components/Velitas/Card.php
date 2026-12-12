<?php

namespace App\View\Components\Velitas;

use App\Enums\VelitaVerdict;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\SeenPet;
use App\Models\User;
use App\Services\Velitas\Velitas;
use App\Services\Velitas\VelitaSummary;
use App\Utils\Enums\PostStatus;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * The velitas of a case page: the lit row for everyone, the "encender" button
 * for the family, and a quiet total once the pet is home.
 */
class Card extends Component
{
    /**
     * Velitas drawn on the case page before the row turns into "+N".
     */
    public const MAX_SHOWN = 8;

    public ?VelitaSummary $summary = null;

    public int $maxShown = self::MAX_SHOWN;

    public function __construct(LostPet|FoundPet|SeenPet|null $post, ?User $viewer = null)
    {
        if ($post instanceof LostPet || $post instanceof FoundPet) {
            $this->summary = app(Velitas::class)->summary($post, $viewer);
        }
    }

    public function shouldRender(): bool
    {
        return $this->summary?->shouldShowCard() ?? false;
    }

    public function canLight(): bool
    {
        return $this->summary?->canLight() ?? false;
    }

    public function isCoolingDown(): bool
    {
        return $this->summary?->verdict === VelitaVerdict::CoolingDown;
    }

    public function isExpired(): bool
    {
        return $this->summary?->post->status === PostStatus::EXPIRED->value;
    }

    public function render(): View
    {
        return view('components.velitas.card');
    }
}
