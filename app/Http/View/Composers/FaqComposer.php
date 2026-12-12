<?php

namespace App\Http\View\Composers;

use App\Models\FrequentlyAskedQuestion;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class FaqComposer
{
    protected $faqs;

    /**
     * Create a new composer.
     *
     * @return void
     */
    public function __construct()
    {
        $this->faqs = Cache::remember('site.faqs', 604800, function () {
            return FrequentlyAskedQuestion::where('display_front', true)
                ->orderBy('position', 'asc')
                ->get();

        });
    }

    /**
     * Bind data to the view.
     *
     * @return void
     */
    public function compose(View $view)
    {
        $view->with('faqs', $this->faqs);
    }
}
