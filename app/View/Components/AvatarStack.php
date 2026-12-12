<?php

namespace App\View\Components;

use App\Models\User;
use App\Services\Community\FacePile;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\View\Component;

/**
 * Overlapping faces of the people behind a count, with a "+N" chip for the
 * rest. Feed it from {@see FacePile}, which already
 * filters private profiles. The `before` slot holds a face the page toggles
 * itself, such as the viewer's while they vote.
 */
class AvatarStack extends Component
{
    /**
     * @param  Collection<int, User>  $faces
     */
    public function __construct(
        public Collection $faces,
        public ?int $total = null,
        public int $size = 28,
        public bool $maskPrivate = false,
    ) {}

    public function remaining(): int
    {
        return $this->total === null ? 0 : max(0, $this->total - $this->faces->count());
    }

    public function render(): View
    {
        return view('components.avatar-stack');
    }
}
