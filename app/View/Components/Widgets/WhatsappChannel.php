<?php

namespace App\View\Components\Widgets;

use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class WhatsappChannel extends Component
{
    /**
     * Create a new component instance.
     */
    public function __construct(
        public ?string $heading = null,
        public ?string $text = null
    ) {}

    /**
     * The channel is no longer available: the invitation only shows while it is
     * switched on in biz.whatsapp_channel.
     */
    public function shouldRender(): bool
    {
        return (bool) config('biz.whatsapp_channel.enabled') && $this->whatsappChannelUrl() !== '';
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View|Closure|string
    {
        return view('components.widgets.whatsapp-channel');
    }

    public function whatsappChannelUrl(): string
    {
        return (string) config('biz.whatsapp_channel.url');
    }
}
