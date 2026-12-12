<?php

namespace App\Http\Controllers;

use App\Utils\SEO\SEOManager;
use Illuminate\View\View;

class AboutController extends Controller
{
    public function __construct(private SEOManager $seoManager)
    {
        // ...
    }

    /**
     * Display the About Us page.
     */
    public function index(): View
    {
        $this->seoManager->apply('Sobre nosotros', asset('/storage/site/opengraph/about.png'));

        return view('landing.about.index');
    }
}
