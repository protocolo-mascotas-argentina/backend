<?php

namespace App\View\Components\Push;

use App\Services\Push\PushGate;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\Component;

/**
 * The meta tag push.js reads: the VAPID public key and where to save this
 * device. Rendered only for accounts that may subscribe, so every other page
 * never registers the site-wide worker.
 */
class Config extends Component
{
    public function __construct(private readonly PushGate $gate) {}

    public function shouldRender(): bool
    {
        return $this->gate->isAvailableFor(Auth::user());
    }

    public function publicKey(): string
    {
        return (string) $this->gate->publicKey();
    }

    public function render(): View
    {
        return view('components.push.config');
    }
}
