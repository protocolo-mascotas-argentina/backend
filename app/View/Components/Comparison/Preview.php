<?php

namespace App\View\Components\Comparison;

use App\Models\PetComparison;
use App\Services\Comparison\ComparisonThumbnail;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * The composite picture of a coincidence, shown as a link into its report.
 * It is the same image a chat app renders when the link is shared, so what a
 * family sees on the page is what they will see in the message.
 */
class Preview extends Component
{
    public ?string $imageUrl;

    public function __construct(
        public PetComparison $petComparison,
        ComparisonThumbnail $thumbnail,
        public bool $linked = true,
    ) {
        $this->imageUrl = $thumbnail->url($petComparison);
    }

    public function render(): View|Closure|string
    {
        return view('components.comparison.preview');
    }
}
