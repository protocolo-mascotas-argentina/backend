<?php

namespace App\Http\Controllers;

use App\Models\Testimonial;
use App\Services\MatchingShowcase\ShowcasePresenter;
use App\Utils\SEO\SEOManager;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class HowItWorksController extends Controller
{
    public function __construct(private SEOManager $seoManager)
    {
        // ...
    }

    /**
     * Display the How It Works page.
     */
    public function index(ShowcasePresenter $showcases): View
    {
        $this->seoManager->apply(
            'Cómo Funciona - Red de búsqueda de mascotas perdidas en Argentina',
            null,
            'Conocé cómo Misión Mascota cruza datos automáticamente para reunir mascotas perdidas con sus familias. Sistema de búsqueda inteligente activo 24/7 en toda Argentina.'
        );

        $testimonials = Cache::remember('how-it-works:testimonials', now()->addMinutes(30), function () {
            return Testimonial::query()
                ->where('approved', true)
                ->where('consent', true)
                ->inRandomOrder()
                ->limit(3)
                ->get();
        });

        return view('how-it-works', [
            'testimonials' => $testimonials,
            'matchingShowcases' => $showcases->published(),
        ]);
    }
}
