<?php

namespace App\View\Components\Ads;

use App\Ads\Models\Ad;
use App\Ads\Models\Placement;
use Illuminate\View\Component;

class AdRotator extends Component
{
    public string $placement;

    public $ads;

    public function __construct(string $placement)
    {
        $this->placement = $placement;

        $placementModel = Placement::where('slug', $placement)->first();

        $this->ads = $placementModel
            ? Ad::where('placement_id', $placementModel->id)
                ->where('status', 'approved')
                ->where('start_at', '<=', now())
                ->where('end_at', '>=', now())
                ->get()
                ->shuffle()
            : collect();
    }

    public function render()
    {
        return view('components.ads.ad-rotator');
    }
}
