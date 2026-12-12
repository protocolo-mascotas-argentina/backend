<?php

namespace App\Providers;

use App\Ads\View\AdsViewComposer;
use App\Http\View\Composers\FaqComposer;
use App\Http\View\Composers\RecentActivitiesComposer;
use App\Http\View\Composers\StatsComposer;
use App\Http\View\Composers\WhatsAppSeenPetComposer;
use App\View\Composers\AnnouncementsComposer;
use App\View\Composers\DashboardLayoutComposer;
use App\View\Composers\ImpersonationComposer;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class ComposerServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap services.
     *
     * @return void
     */
    public function boot()
    {
        View::composer(
            ['_faq'],
            FaqComposer::class
        );

        View::composer(
            ['landing._stats'],
            StatsComposer::class
        );

        View::composer(
            ['landing._recent-activities'],
            RecentActivitiesComposer::class
        );

        View::composer(
            ['banners._whatsapp-seen', 'banners._whatsapp'],
            WhatsAppSeenPetComposer::class
        );

        View::composer('_announcements', AnnouncementsComposer::class);

        View::composer('ads.banner', AdsViewComposer::class);

        View::composer('components.impersonation.banner', ImpersonationComposer::class);

        View::composer('layouts.dashboard', DashboardLayoutComposer::class);
    }
}
