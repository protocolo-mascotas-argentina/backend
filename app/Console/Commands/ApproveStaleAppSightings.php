<?php

namespace App\Console\Commands;

use App\Services\MobileApp\AppSightingReview;
use Illuminate\Console\Command;

/**
 * Approves the app sightings nobody reviewed within MobileAppSettings::sightingReviewHours.
 */
class ApproveStaleAppSightings extends Command
{
    protected $signature = 'app:approve-stale-app-sightings';

    protected $description = 'Aprueba los avistajes de la app que pasaron el plazo de revisión sin que nadie los revise';

    public function handle(AppSightingReview $review): int
    {
        $this->info($review->approveStale().' avistajes aprobados.');

        return self::SUCCESS;
    }
}
