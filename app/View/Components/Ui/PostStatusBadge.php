<?php

namespace App\View\Components\Ui;

use App\Utils\Enums\PostStatus;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class PostStatusBadge extends Component
{
    public ?PostStatus $postStatus;

    /**
     * Post models store the raw status character, so accept both the string and
     * the enum and normalise here.
     */
    public function __construct(PostStatus|string|null $status = null)
    {
        $this->postStatus = $status instanceof PostStatus
            ? $status
            : PostStatus::tryFrom((string) $status);
    }

    public function render(): View|Closure|string
    {
        return view('components.ui.post-status-badge');
    }
}
