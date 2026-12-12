<?php

namespace App\Http\Controllers;

use App\Utils\SEO\SEOManager;
use Illuminate\Http\Request;

class LandingController extends Controller
{
    public function __construct(private SEOManager $seoManager)
    {
        // ...
    }

    public function index(Request $request)
    {
        $this->seoManager->apply('Perros y Gatos perdidos y encontrados en Argentina');

        return view('welcome');
    }
}
