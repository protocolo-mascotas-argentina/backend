<?php

namespace App\Http\Controllers;

use App\Services\Press\PressCoverage;
use App\Utils\SEO\SEOManager;
use Illuminate\View\View;

class PressController extends Controller
{
    public function __construct(private SEOManager $seoManager, private PressCoverage $pressCoverage) {}

    /**
     * Display the press coverage page.
     */
    public function index(): View
    {
        $articles = $this->pressCoverage->articles();

        $this->seoManager->apply(
            'Prensa - Somos comunidad',
            $articles->first(fn ($article): bool => $article->thumbnail !== null)?->thumbnailUrl(),
            'Notas, entrevistas, radio y video sobre Misión Mascota, la red de ayuda a mascotas perdidas y encontradas en Argentina.'
        );

        return view('press.index', compact('articles'));
    }
}
