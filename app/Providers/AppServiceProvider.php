<?php

namespace App\Providers;

use App\Contracts\ResolvesZoneSponsor;
use App\Http\Middleware\ThrottleRequestsPerRoute;
use App\Notifications\Channels\SafeTelegramChannel;
use App\Services\Comparison\TagIdfMap;
use App\Services\Mail\OutboundMail;
use App\Services\Queue\JobRunRecorder;
use App\Services\QuickSearch\SearchIndexTriggers;
use App\Services\Sponsors\SponsorSelector;
use App\Services\WebSearch\WebSearchHitCollector;
use App\Utils\EXIF\ExifReader;
use App\Utils\EXIF\ExifReaderInterface;
use GrahamCampbell\Markdown\Facades\Markdown as GrahamCampbellMarkdown;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\AliasLoader;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use NotificationChannels\Telegram\TelegramChannel;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(WebSearchHitCollector::class);

        // Shared so that flushing it from a controller also clears the copy the
        // comparison engine is holding.
        $this->app->scoped(TagIdfMap::class);

        // A singleton, not scoped: the worker forgets scoped instances between
        // jobs, and the recorder holds the open run from start to finish.
        $this->app->singleton(JobRunRecorder::class);

        // Bound rather than aliased in the Kernel so that tests calling
        // withoutMiddleware(ThrottleRequests::class) still switch it off.
        $this->app->bind(ThrottleRequests::class, ThrottleRequestsPerRoute::class);

        $this->app->bind(TelegramChannel::class, SafeTelegramChannel::class);

        AliasLoader::getInstance()->alias('Markdown', GrahamCampbellMarkdown::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->app->bind(ExifReaderInterface::class, ExifReader::class);
        $this->app->bind(ResolvesZoneSponsor::class, SponsorSelector::class);

        Blade::directive('money', function ($money) {
            return "<?php echo '$&nbsp;' . number_format($money, 0, ',', ''); ?>";
        });

        $this->registerOutboundMailLimiter();
        $this->guardAgainstLazyLoading();

        SearchIndexTriggers::register();
    }

    /**
     * A relation read row by row in a loop is an N+1 that only hurts once the
     * data grows. Outside production it throws, so tests and local pages
     * catch it; in production it is logged instead of breaking the page.
     */
    protected function guardAgainstLazyLoading(): void
    {
        Model::preventLazyLoading();

        if ($this->app->isProduction()) {
            Model::handleLazyLoadingViolationUsing(function (Model $model, string $relation): void {
                logger()->warning('Lazy loading violation', [
                    'model' => $model::class,
                    'relation' => $relation,
                    'url' => request()?->fullUrl(),
                ]);
            });
        }
    }

    /**
     * One global budget shared by every worker, command and request that sends
     * mail, so the provider never sees more than the configured rate no matter
     * how many processes are sending at once.
     */
    protected function registerOutboundMailLimiter(): void
    {
        RateLimiter::for(OutboundMail::LIMITER, fn (): array => [
            Limit::perHour((int) config('biz.email.max_per_hour'))->by(OutboundMail::HOURLY_KEY),
            Limit::perMinute((int) config('biz.email.max_per_minute'))->by(OutboundMail::MINUTE_KEY),
        ]);
    }
}
