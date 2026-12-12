<?php

namespace App\Jobs;

use App\Models\LostPet;
use App\Services\Comparison\FoundPetScanner;
use App\Services\Comparison\SightingScanner;
use App\Services\Process\Geo\RadiusCalc;
use App\Utils\Enums\PostStatus;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Queue\SerializesModels;

/**
 * A lost pet's search radius widens every day it stays lost, until it reaches
 * the cap. Targeted scans only fire on events, so this daily pass scores the
 * found and seen posts each still-growing radius has reached since, without
 * rescoring any pair already compared.
 */
class ScanGrowingRadiiJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Comfortably past the age at which RadiusCalc reaches its cap.
     */
    private const MAX_GROWING_MONTHS = 13;

    public int $tries = 3;

    public int $timeout = 1200;

    public function middleware(): array
    {
        return [
            (new WithoutOverlapping('growing-radii-scanner'))
                ->expireAfter($this->timeout + 60)
                ->dontRelease(),
        ];
    }

    public function handle(FoundPetScanner $foundPetScanner, SightingScanner $sightingScanner, RadiusCalc $radiusCalc): void
    {
        $startTime = microtime(true);
        $yesterday = Carbon::now()->subDay();
        $scanned = 0;

        LostPet::with(['location', 'petable.tags'])
            ->whereHas('petable')
            ->where('status', PostStatus::ACTIVE->value)
            ->where('lost_at', '>=', Carbon::now()->subMonths(self::MAX_GROWING_MONTHS))
            ->chunkById(100, function ($lostPets) use ($foundPetScanner, $sightingScanner, $radiusCalc, $yesterday, &$scanned): void {
                foreach ($lostPets as $lostPet) {
                    if ($radiusCalc->determine($lostPet, FoundPetScanner::DEFAULT_RADIUS, $yesterday) >= RadiusCalc::MAX_RADUIS) {
                        continue;
                    }

                    $foundPetScanner->scanUncompared($lostPet);
                    $sightingScanner->scanUncompared($lostPet);
                    $scanned++;
                }
            });

        $elapsedTimeSecs = number_format(microtime(true) - $startTime, 2);
        logger()->info("Growing Radii Scanned. LostPets='{$scanned}' Elapsed Time='{$elapsedTimeSecs}' secs");
    }
}
