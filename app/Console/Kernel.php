<?php

namespace App\Console;

use App\Console\Commands\ApproveStaleAppSightings;
use App\Console\Commands\Background\BuildJourneys;
use App\Console\Commands\Background\CalculateVotesBalances;
use App\Console\Commands\Background\CheckCredentialsExpiry;
use App\Console\Commands\Background\CleanupCredentialDrafts;
use App\Console\Commands\Background\GenerateSitemapCommand;
use App\Console\Commands\Background\NotifyDarkVelitas;
use App\Console\Commands\Background\ProcessMatchCases;
use App\Console\Commands\Background\PromoteWorthCheckingMatches;
use App\Console\Commands\Background\PurgeReviewLists;
use App\Console\Commands\Background\RemindPostCompletion;
use App\Console\Commands\Background\SendCredentialExpiryReminders;
use App\Console\Commands\Background\SendCredentialInvites;
use App\Console\Commands\Background\SendLostPetExpiryReminders;
use App\Console\Commands\Background\SendPetSearchReminders;
use App\Console\Commands\Background\SendWeeklyPrayers;
use App\Console\Commands\CheckLinksValidity;
use App\Console\Commands\CleanupPetComparisons;
use App\Console\Commands\GenerateWeeklyPetsHtmlReport;
use App\Console\Commands\GenerateXSmallThumbnails;
use App\Console\Commands\IndexPetSearchDocuments;
use App\Console\Commands\InstagramCheckCollaboratorsCommand;
use App\Console\Commands\InstagramPublishDueCommand;
use App\Console\Commands\ProcessMailgunBounces;
use App\Console\Commands\PruneAbandonedSignups;
use App\Console\Commands\PruneCaseReviews;
use App\Console\Commands\PrunePetPosts;
use App\Console\Commands\PruneTrackingData;
use App\Console\Commands\PurgeAppReports;
use App\Console\Commands\PurgeCalcoPackages;
use App\Console\Commands\PurgePhotoLookupImages;
use App\Console\Commands\PurgeQuickSearches;
use App\Console\Commands\RebuildReputation;
use App\Console\Commands\RollupApiRequests;
use App\Console\Commands\RollupAppStats;
use App\Console\Commands\RotateAppStatsSalt;
use App\Console\Commands\ScanGrowingRadii;
use App\Console\Commands\ScanPetComparisons;
use App\Console\Commands\ScanPetSightseeings;
use App\Console\Commands\ScanWebSightings;
use App\Console\Commands\ScorePhotoSimilarityCommand;
use App\Console\Commands\SendCalcoPackageFollowups;
use App\Console\Commands\Sponsors\NotifySponsorContractEndings;
use App\Console\Commands\Sponsors\RefreshSponsorContracts;
use App\Console\Commands\SweepUnverifiedPosts;
use App\Console\Commands\ValidateMatchingShowcases;
use App\Models\AiUsageEvent;
use App\Models\ApiRequest;
use App\Models\AppCaseSubmission;
use App\Models\AppRelayKnock;
use App\Models\CspViolation;
use App\Models\FormFunnelEvent;
use App\Models\JobRun;
use App\Models\PostDraft;
use App\Models\PushDelivery;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;
use Spatie\MediaLibrary\MediaCollections\Commands\CleanCommand;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        // Lost vs found/seen pairs are scored by targeted jobs as each post goes
        // live or changes; these full sweeps are a weekly safety net only.
        $schedule->command(ScanPetComparisons::class)
            ->saturdays()
            ->at('23:00')
            ->withoutOverlapping()
            ->onOneServer();

        $schedule->command(ScanPetSightseeings::class)
            ->saturdays()
            ->at('23:30')
            ->withoutOverlapping()
            ->onOneServer();

        // Lost pets' radii widen daily; score only the counterparts newly reached.
        $schedule->command(ScanGrowingRadii::class)
            ->dailyAt('02:15')
            ->withoutOverlapping()
            ->onOneServer();

        $schedule->command(ScanWebSightings::class)
            ->hourly()
            ->withoutOverlapping()
            ->onOneServer();

        // Shadow photo similarity for supported posts; picks up pairs found after the apoyo.
        $schedule->command(ScorePhotoSimilarityCommand::class)
            ->dailyAt('04:30')
            ->when(fn (): bool => (bool) config('biz.photo_similarity.enabled'))
            ->withoutOverlapping()
            ->onOneServer();

        // Sponsorship contracts follow their dates even if nobody touches them.
        // Expiry is date-aware at serve time; only activation waits on this run.
        $schedule->command(RefreshSponsorContracts::class)
            ->everyFifteenMinutes()
            ->withoutOverlapping()
            ->onOneServer();

        // Una velita dura 48 h: avisamos a la familia cuando se apaga la última.
        $schedule->command(NotifyDarkVelitas::class)
            ->everyFifteenMinutes()
            ->withoutOverlapping()
            ->onOneServer();

        // Avisos rápidos: recordamos completar a las 2 h y, si falta tamaño o color, a las 24 h.
        $schedule->command(RemindPostCompletion::class)
            ->everyFifteenMinutes()
            ->withoutOverlapping()
            ->onOneServer();

        // Avisos publicados sin confirmar el e-mail: recordatorio a las 24 h, se ocultan a las 48 h.
        $schedule->command(SweepUnverifiedPosts::class)
            ->everyFifteenMinutes()
            ->withoutOverlapping()
            ->onOneServer();

        $schedule->command(NotifySponsorContractEndings::class)
            ->dailyAt('09:30')
            ->withoutOverlapping()
            ->onOneServer();

        // Balances are refreshed as each vote is cast or withdrawn; this full
        // recount only repairs drift, so it runs once a night.
        $schedule->command(CalculateVotesBalances::class)->withoutOverlapping()->onOneServer()->dailyAt('04:05');

        // El proceso de coincidencias: primero se habilitan las comparativas que
        // la comunidad ya respaldó, después se mueven los casos abiertos
        // (recordatorios, vencimientos y cierres).
        $schedule->command(PromoteWorthCheckingMatches::class)->withoutOverlapping()->hourly();
        $schedule->command(InstagramCheckCollaboratorsCommand::class)->withoutOverlapping()->hourly();
        // Instagram posting queue: at most one scheduled case per run.
        $schedule->command(InstagramPublishDueCommand::class)->withoutOverlapping()->onOneServer()->everyFiveMinutes();
        $schedule->command(ProcessMatchCases::class)->withoutOverlapping()->dailyAt('08:30');
        $schedule->command(CleanupPetComparisons::class)->withoutOverlapping()->dailyAt('00:30');
        $schedule->command(ValidateMatchingShowcases::class)->withoutOverlapping()->dailyAt('03:40');
        // Las listas de revisión vencidas se borran pasado el período de gracia.
        $schedule->command(PurgeReviewLists::class)->withoutOverlapping()->dailyAt('03:50');
        // Fuera de la hora en punto: recorre el sitio por HTTP y competía con
        // el resto de las tareas que se apilan a las 00:00.
        $schedule->command(GenerateSitemapCommand::class)->withoutOverlapping()->dailyAt('03:20');

        /*
         * The retention periods the privacy policy promises. It runs early,
         * daily, because a period nobody enforces is not a period.
         */
        $schedule->command(PruneTrackingData::class)->withoutOverlapping()->dailyAt('03:40');
        $schedule->command(PruneAbandonedSignups::class)->withoutOverlapping()->dailyAt('03:55');
        $schedule->command(PruneCaseReviews::class)->withoutOverlapping()->dailyAt('03:45');
        $schedule->command(PurgeAppReports::class)->withoutOverlapping()->dailyAt('03:50');
        // App usage statistics: a new salt each year, raw reports summed into weeks after 13 months.
        $schedule->command(RotateAppStatsSalt::class)->withoutOverlapping()->onOneServer()->yearlyOn(1, 1, '00:05');
        $schedule->command(RollupAppStats::class)->withoutOverlapping()->onOneServer()->weeklyOn(1, '04:10');
        // Old seen posts become tombstones; off until PruningSettings::enabled.
        $schedule->command(PrunePetPosts::class, ['--kind=seen'])->withoutOverlapping()->onOneServer()->dailyAt('03:50');
        // App sightings nobody reviewed in time reach logged-in users anyway.
        $schedule->command(ApproveStaleAppSightings::class)->withoutOverlapping()->onOneServer()->hourly();
        $schedule->command(PurgePhotoLookupImages::class)->withoutOverlapping()->dailyAt('03:50');
        $schedule->command(PurgeQuickSearches::class)->withoutOverlapping()->dailyAt('03:55');
        $schedule->command(PurgeCalcoPackages::class)->withoutOverlapping()->dailyAt('03:58');
        $schedule->command(RollupApiRequests::class)->withoutOverlapping()->onOneServer()->dailyAt('03:15');
        $schedule->command('model:prune', ['--model' => [JobRun::class, AiUsageEvent::class, FormFunnelEvent::class, PostDraft::class, AppCaseSubmission::class, AppRelayKnock::class, CspViolation::class, ApiRequest::class, PushDelivery::class]])->withoutOverlapping()->dailyAt('03:35');
        $schedule->command(SendCalcoPackageFollowups::class)->withoutOverlapping()->dailyAt('10:30');

        // Búsqueda rápida: posts are re-indexed as they change; this nightly
        // pass catches what slipped through and drops posts no longer searchable.
        $schedule->command(IndexPetSearchDocuments::class)->withoutOverlapping()->onOneServer()->dailyAt('03:25');

        // Links are judged when they are saved; the verdict only depends on the
        // allow/block lists in config/links.php, so a nightly pass covers deploys.
        $schedule->command(CheckLinksValidity::class)->withoutOverlapping()->onOneServer()->dailyAt('04:10');

        // Send lost pet expiry reminders daily at 9:00 AM
        $schedule->command(SendLostPetExpiryReminders::class)
            ->dailyAt('09:00')
            ->withoutOverlapping()
            ->onOneServer();

        // IDM: vigencias, avisos de vencimiento, invitaciones y limpieza de borradores.
        $schedule->command(CheckCredentialsExpiry::class)
            ->dailyAt('02:40')
            ->withoutOverlapping()
            ->onOneServer();

        $schedule->command(SendCredentialExpiryReminders::class)
            ->dailyAt('09:45')
            ->withoutOverlapping()
            ->onOneServer();

        $schedule->command(SendCredentialInvites::class)
            ->dailyAt('10:15')
            ->withoutOverlapping()
            ->onOneServer();

        $schedule->command(CleanupCredentialDrafts::class)
            ->dailyAt('03:40')
            ->withoutOverlapping()
            ->onOneServer();

        $schedule->command(BuildJourneys::class)
            ->withoutOverlapping()
            ->dailyAt('03:10');

        $schedule->command(RebuildReputation::class)
            ->dailyAt('03:25')
            ->withoutOverlapping()
            ->onOneServer();

        $schedule->command(SendPetSearchReminders::class)
            ->dailyAt('09:15')
            ->withoutOverlapping()
            ->onOneServer();

        // Weekly Sunday prayers list to the community Telegram channel
        $schedule->command(SendWeeklyPrayers::class)
            ->sundays()
            ->at('20:30')
            ->withoutOverlapping()
            ->onOneServer();

        // Generate xsmall thumbnails for marquee widget (catch up on any missing ones)
        $schedule->command(GenerateXSmallThumbnails::class)
            ->monthlyOn(1, '03:00')
            ->withoutOverlapping()
            ->onOneServer();

        // Media Library
        $schedule->command(CleanCommand::class)->withoutOverlapping()->weekly();

        // Weekly Reports - Generate on Mondays at 01:00 AM
        $schedule->command(GenerateWeeklyPetsHtmlReport::class)
            ->mondays()
            ->at('01:00')
            ->withoutOverlapping()
            ->onOneServer()
            ->emailOutputOnFailure(config('mail.admin_email'));

        // Specially Extended Search
        $schedule->command(ScanPetComparisons::class, ['radius' => 900])
            ->fridays()
            ->at('23:00')
            ->withoutOverlapping()
            ->onOneServer();

        // Rebotes permanentes: se bloquea el email y se dan de baja las
        // publicaciones vencidas que quedaron sin forma de contacto.
        $schedule->command(ProcessMailgunBounces::class)
            ->dailyAt('04:20')
            ->withoutOverlapping()
            ->onOneServer();

        // GeoIP Database Updates - Run weekly on Wednesdays at 03:00 AM
        // MaxMind releases updates on the first Tuesday of each month
        $schedule->command('geoip:update')
            ->wednesdays()
            ->at('03:00')
            ->withoutOverlapping()
            ->onOneServer();
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
