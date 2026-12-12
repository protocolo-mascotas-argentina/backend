<?php

namespace App\Http\Controllers;

use App\Utils\SEO\SEOManager;

class InstructionsLostFollowupController extends Controller
{
    public function __construct(private SEOManager $seoManager)
    {
        // ...
    }

    public function index()
    {
        $this->seoManager->apply('Ya publiqué a mi mascota perdida ¿Ahora qué?', asset('/storage/site/opengraph/instructivo-familias-seguimiento.png'));

        return view('instructions.lost-followup.index');
    }
}
