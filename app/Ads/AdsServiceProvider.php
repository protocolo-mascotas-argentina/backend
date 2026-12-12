<?php

namespace App\Ads;

use App\Ads\Blade\AdBannerComponent;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class AdsServiceProvider extends ServiceProvider
{
    public function boot()
    {
        // Views: resources/views/vendor/ads
        $this->loadViewsFrom(resource_path('views/vendor/ads'), 'ads');

        // Routes (optional - use routes file if desired)
        // $this->loadRoutesFrom(__DIR__.'/routes/web.php');

        // Blade Components
        Blade::component('ad-banner', AdBannerComponent::class);

        // Optional: publish migrations later for package use
        // $this->publishes([...], 'ads-migrations');
    }

    public function register()
    {
        //
    }
}
