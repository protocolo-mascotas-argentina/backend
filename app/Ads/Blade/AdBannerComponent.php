<?php

namespace App\Ads\Blade;

use App\Ads\Models\Placement;
use Illuminate\View\Component;

class AdBannerComponent extends Component
{
    public string $placement;

    public function __construct(string $placement)
    {
        $this->placement = $placement;
    }

    public function render()
    {
        $ad = Placement::where('slug', $this->placement)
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
            ->first()?->ads?->first();

        return view('ads::components.ad-banner')->with('ad', $ad);
    }
}
