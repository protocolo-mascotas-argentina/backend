<?php

namespace App\Http\Controllers;

use App\Utils\SEO\SEOManager;

class InstructionsReasonsController extends Controller
{
    public function __construct(private SEOManager $seoManager)
    {
        // ...
    }

    public function index()
    {
        $this->seoManager->apply('9 motivos para recurrir a Misión Mascota', asset('/storage/site/opengraph/instructivo-motivos.png'));

        return view('instructions.reasons.index');
    }
}
