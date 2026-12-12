<?php

namespace App\View\Composers;

use App\Models\Announcement;
use Carbon\Carbon;
use Illuminate\Cache\Repository as CacheRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\View\View;

class AnnouncementsComposer
{
    /**
     * @var \Illuminate\Database\Eloquent\Collection<int, \App\Models\Announcement>
     */
    protected Collection $announcements;

    /**
     * Create a new stats composer.
     *
     * @return void
     */
    public function __construct(CacheRepository $cache)
    {
        $announcements = $cache->remember('announcements', 60, function () {
            return Announcement::where('created_at', '>', Carbon::now()->subDays(2))
                ->where('end_date', '>', Carbon::now())
                ->get();
        });

        $this->announcements = $announcements;
    }

    /**
     * Bind data to the view.
     *
     * @return void
     */
    public function compose(View $view)
    {
        $view->with('announcements', $this->announcements);
    }
}
