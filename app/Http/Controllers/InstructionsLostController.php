<?php

namespace App\Http\Controllers;

use App\Utils\SEO\SEOManager;

class InstructionsLostController extends Controller
{
    public function __construct(private SEOManager $seoManager)
    {
        // ...
    }

    public function index()
    {
        $this->seoManager->apply('¿Qué hacer si se perdió mi mascota?', asset('/storage/site/opengraph/instructivo-familias.png'));

        return view('instructions.lost.index');
    }
}
