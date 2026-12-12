<?php

namespace App\Http\Controllers;

use App\Models\QuickSightseeing;
use App\Utils\SEO\SEOManager;
use Illuminate\View\View;

class QuickSightseeingBrowseController extends Controller
{
    public function __construct(
        private SEOManager $seoManager
    ) {}

    public function index(): View
    {
        $this->seoManager->apply(
            'Avistajes de mascotas en la calle',
            null,
            'Mascotas avistadas en la calle por la comunidad. Ayudanos a reunirlas con sus familias.'
        );

        $sightseeings = QuickSightseeing::query()
            ->visibleTo(auth()->user())
            ->orderByDesc('seen_at')
            ->with(['formSubmission', 'media'])
            ->simplePaginate(12);

        return view('quick-sightseeings.index', [
            'sightseeings' => $sightseeings,
        ]);
    }

    public function show(QuickSightseeing $quickSightseeing): View
    {
        if (! $quickSightseeing->isVisibleTo(auth()->user())) {
            abort(403);
        }

        $quickSightseeing->load(['formSubmission', 'media', 'linkedPost']);

        $photoUrl = $quickSightseeing->getPrimaryPhotoUrl();

        $this->seoManager->apply(
            'Avistaje de mascota - '.$quickSightseeing->getLocationString(),
            $photoUrl,
            str($quickSightseeing->description)->limit(160)->toString()
        );

        return view('quick-sightseeings.show', [
            'sightseeing' => $quickSightseeing,
            'photoUrl' => $photoUrl,
        ]);
    }
}
