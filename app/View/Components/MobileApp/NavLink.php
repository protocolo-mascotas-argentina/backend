<?php

namespace App\View\Components\MobileApp;

use App\Services\MobileApp\MobileAppLink;
use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * Phone icon in the navigation that opens the phone app, or goes back to the screen the
 * visitor left when they came from it.
 */
class NavLink extends Component
{
    public string $url;

    public function __construct(MobileAppLink $links)
    {
        $this->url = $links->url();
    }

    public function render(): View
    {
        return view('components.mobile-app.nav-link');
    }
}
