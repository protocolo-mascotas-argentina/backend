<?php

namespace App\View\Components\MobileApp;

use App\Services\MobileApp\MobileAppLink;
use Illuminate\Http\Request;
use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * "Viniste desde la app · Volver": remembers, for the rest of the tab, that the visitor
 * came from the phone app and offers the way back to the screen they left.
 */
class ReturnBar extends Component
{
    public ?string $capturedReturnUrl;

    public function __construct(MobileAppLink $links, Request $request)
    {
        $this->capturedReturnUrl = $links->returnUrlFrom($request);
    }

    public function render(): View
    {
        return view('components.mobile-app.return-bar');
    }
}
