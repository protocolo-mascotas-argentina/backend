<?php

namespace App\Ads\View;

use App\Ads\Models\Placement;
use Illuminate\View\View;

class AdsViewComposer
{
    public function compose(View $view)
    {
        // Try to get a placement slug from the view data, or fallback to 'landing_top'
        $placementSlug = $view->getData()['placement'] ?? 'landing_top';

        $placement = Placement::where('slug', $placementSlug)
            ->with(['ads' => function ($query) {
                $query->where('status', 'approved')
                    ->where(function ($q) {
                        $q->whereNull('start_at')->orWhere('start_at', '<=', now());
                    })
                    ->where(function ($q) {
                        $q->whereNull('end_at')->orWhere('end_at', '>=', now());
                    })
                    ->latest()
                    ->limit(1);
            }])
            ->first();

        $view->with('ad', $placement?->ads?->first());
    }
}
