<?php

namespace App\Http\View\Composers;

use App\Models\User;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;
use Spatie\Activitylog\Models\Activity;

class RecentActivitiesComposer
{
    protected ?Collection $recentActivities;

    /**
     * Create a new composer.
     *
     * @return void
     */
    public function __construct()
    {
        $this->recentActivities = Cache::remember('landingRecentActivities', 120, function () {
            $excludedTypes = ['warn', 'error', 'alert', 'sys', 'danger'];

            return Activity::with([
                'causer' => fn (MorphTo $morphTo) => $morphTo->morphWith([User::class => ['profile.media']]),
                'subject',
            ])
                ->whereNotNull('causer_id')
                ->latest('created_at')
                ->limit(80)
                ->get()
                ->reject(fn ($activity) => in_array($activity->getProperty('type'), $excludedTypes))
                ->values();
        });
    }

    /**
     * Bind data to the view.
     *
     * @return void
     */
    public function compose(View $view)
    {
        $view->with([
            'recentActivities' => $this->recentActivities,
        ]);
    }
}
