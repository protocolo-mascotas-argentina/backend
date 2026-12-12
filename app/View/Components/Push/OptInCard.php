<?php

namespace App\View\Components\Push;

use App\Services\Push\PushGate;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\Component;

/**
 * "¿Te avisamos al instante…?": our own card first, the browser's prompt only
 * after "Sí", because a refused native prompt can't be asked again. "Ahora no"
 * hides it on this device for 30 days (localStorage). On an iPhone outside
 * the installed app it explains how to add it to the home screen instead.
 * In the panel context it stays visible as an on/off control.
 */
class OptInCard extends Component
{
    public const CONTEXTS = ['post-published', 'preferences', 'panel'];

    public function __construct(
        private readonly PushGate $gate,
        public string $context = 'preferences',
    ) {}

    public function shouldRender(): bool
    {
        return in_array($this->context, self::CONTEXTS, true) && $this->gate->isAvailableFor(Auth::user());
    }

    public function persistent(): bool
    {
        return $this->context !== 'post-published';
    }

    public function render(): View
    {
        return view('components.push.opt-in-card');
    }
}
