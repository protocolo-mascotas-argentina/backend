<?php

namespace App\View\Components;

use App\Models\Meetup;
use App\Utils\Enums\MeetupStatus;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * Landing pill pointing at the next charla. Dismissing it is remembered per
 * charla, so the next one shows up again.
 */
class NextMeetupPill extends Component
{
    public ?Meetup $meetup;

    public function __construct()
    {
        $this->meetup = Meetup::query()
            ->where('status', MeetupStatus::Published)
            ->where('starts_at', '>', now())
            ->orderBy('starts_at')
            ->first();
    }

    public function shouldRender(): bool
    {
        return $this->meetup !== null;
    }

    public function render(): View|Closure|string
    {
        return view('components.next-meetup-pill');
    }
}
