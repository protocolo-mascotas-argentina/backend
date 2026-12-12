<?php

namespace App\View\Components\Inbox;

use App\Services\Inbox\Inbox;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * Inbox entry in the top bar with a red count of threads holding something
 * new. The bell's poll keeps the count fresh through an `inbox-unread` event.
 */
class Envelope extends Component
{
    public int $unread = 0;

    /**
     * @param  'icon'|'menu'  $variant  Round icon for the bar, or a labelled row for mobile menus.
     */
    public function __construct(Inbox $inbox, public string $variant = 'icon')
    {
        $user = auth()->user();

        if ($user !== null) {
            $this->unread = $inbox->unreadThreadCount($user);
        }
    }

    public function shouldRender(): bool
    {
        return auth()->check();
    }

    public function render(): View|Closure|string
    {
        return view('components.inbox.envelope');
    }
}
