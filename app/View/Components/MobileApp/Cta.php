<?php

namespace App\View\Components\MobileApp;

use App\Services\MobileApp\MobileAppLink;
use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * The landing's big call to carry the cases in the phone app.
 */
class Cta extends Component
{
    public string $url;

    /**
     * @param  'block'|'hero'  $variant  block: the full landing's wide button; hero: a compact pill.
     */
    public function __construct(MobileAppLink $links, public string $variant = 'block')
    {
        $this->url = $links->url();
    }

    public function render(): View
    {
        return view('components.mobile-app.cta');
    }
}
