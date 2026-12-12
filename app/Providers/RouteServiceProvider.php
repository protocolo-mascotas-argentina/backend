<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends ServiceProvider
{
    /**
     * The path to your application's "home" route.
     *
     * Typically, users are redirected here after authentication.
     *
     * @var string
     */
    public const HOME = '/panel';

    /**
     * Define your route model bindings, pattern filters, and other route configuration.
     */
    public function boot(): void
    {
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });
        RateLimiter::for('feed-api', function ($request) {
            return $request->user()
                ? Limit::perMinute(50)->by($request->user()->id) // antes: 30
                : Limit::perMinute(15)->by($request->ip());      // antes: 10
        });
        RateLimiter::for('quick-sighting', function (Request $request) {
            return $request->user()
                ? Limit::none()
                : Limit::perMinute(3)->by($request->ip());
        });
        RateLimiter::for('inbox-message', function (Request $request) {
            return Limit::perMinute(20)->by('inbox-message:'.$request->user()?->id);
        });
        RateLimiter::for('mobile-app-cases', function (Request $request) {
            $action = (string) $request->route()?->getName();
            $token = (string) $request->route('token');

            return match ($action) {
                'api.v1.app-cases.store' => Limit::perMinute(6)->by('app-cases-store:'.$request->ip()),
                'api.v1.app-cases.verify' => Limit::perMinute(10)->by('app-cases-verify:'.$request->ip().'|'.$token),
                'api.v1.app-cases.resend' => Limit::perMinute(3)->by('app-cases-resend:'.$token),
                'api.v1.app-cases.close' => Limit::perMinute(10)->by('app-cases-close:'.$request->ip()),
                default => Limit::perMinute(30)->by('app-cases:'.$request->ip()),
            };
        });
        // One batch a day per phone, a few more after a long time offline. Mobile carriers put many phones behind one address.
        RateLimiter::for('mobile-app-stats', function (Request $request) {
            $id = is_string($request->input('id')) ? $request->input('id') : '';

            return [Limit::perMinute(120)->by('app-stats:'.$request->ip()), Limit::perHour(6)->by('app-stats-id:'.$id)];
        });

        RateLimiter::for('mobile-app-stats-reach', function (Request $request) {
            return Limit::perMinute(30)->by('app-stats-reach:'.$request->ip());
        });

        RateLimiter::for('mobile-app-spread', function (Request $request) {
            return Limit::perMinute(10)->by('app-spread:'.$request->ip());
        });

        RateLimiter::for('mobile-app-relay', function (Request $request) {
            return $request->route()?->getName() === 'api.v1.app-relay.knocks.store'
                ? Limit::perMinute(10)->by('app-relay-store:'.$request->ip())
                : Limit::perMinute(20)->by('app-relay-pull:'.$request->ip());
        });
        RateLimiter::for('mobile-app-sightings', function (Request $request) {
            return Limit::perMinute(6)->by('app-sightings:'.$request->ip());
        });
        RateLimiter::for('mobile-app-moderation', function (Request $request) {
            return $request->route()?->getName() === 'api.v1.app-moderation.reports.store'
                ? Limit::perMinute(6)->by('app-reports:'.$request->ip())
                : Limit::perMinute(30)->by('app-tombstones:'.$request->ip());
        });
        RateLimiter::for('mobile-app-trust', function (Request $request) {
            return Limit::perMinute(10)->by('app-trust:'.$request->ip());
        });
        RateLimiter::for('mobile-app-staff', function (Request $request) {
            return $request->route()?->getName() === 'api.v1.app-staff.link'
                ? Limit::perMinute(10)->by('app-staff-link:'.$request->ip())
                : Limit::perMinute(60)->by('app-staff:'.$request->ip());
        });
        RateLimiter::for('bulk-email', function () {
            return Limit::perMinute(max(1, (int) config('biz.email.max_per_minute')))->by('bulk-email');
        });

        $this->routes(function () {
            Route::middleware('api')
                ->prefix('api')
                ->group(base_path('routes/api.php'));

            Route::middleware('web')
                ->group(base_path('routes/web.php'));

            Route::middleware(SubstituteBindings::class)
                ->group(base_path('routes/meidam.php'));
        });
    }
}
