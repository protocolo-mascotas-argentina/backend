<?php

namespace App\View\Components\Ownership;

use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\PostOwnershipOffer;
use App\Models\SeenPet;
use App\Services\Ownership\PostOwnershipTransfer;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\View\Component;

/**
 * Team widget on a case page: hand the post to another account, follow the
 * pending offer and read every past handover.
 */
class StaffTools extends Component
{
    public ?PostOwnershipOffer $pending = null;

    /**
     * @var Collection<int, PostOwnershipOffer>
     */
    public Collection $history;

    public function __construct(public LostPet|FoundPet|SeenPet|null $post)
    {
        $this->history = collect();

        if ($post === null || ! auth()->user()?->can('transfer post ownership')) {
            return;
        }

        $transfer = app(PostOwnershipTransfer::class);
        $this->pending = $transfer->pendingFor($post);
        $this->history = $transfer->history($post);
    }

    public function shouldRender(): bool
    {
        return $this->post !== null && (auth()->user()?->can('transfer post ownership') ?? false);
    }

    public function hasFamily(): bool
    {
        return ! $this->post instanceof SeenPet;
    }

    public function isLostPost(): bool
    {
        return $this->post instanceof LostPet;
    }

    public function render(): View|Closure|string
    {
        return view('components.ownership.staff-tools');
    }
}
