<?php

namespace App\Jobs;

use App\Models\LostPet;
use App\Services\Comparison\MatchAlerter;
use App\Services\Comparison\SightingScanner;
use App\Utils\Enums\PostStatus;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Queue\SerializesModels;

/**
 * Weekly safety net behind the targeted sighting scans: walks every active
 * lost pet and rescores the pairs not compared in the last hour. Alerts are
 * raised per pair by {@see MatchAlerter}.
 */
class ProcessPetSightseeingsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 600;

    public int $radius;

    public int $margin;

    public function __construct(int $radius = 60, int $margin = 0)
    {
        $this->radius = $radius;
        $this->margin = $margin;
    }

    public function middleware(): array
    {
        return [
            (new WithoutOverlapping('sightseeings-scanner'))
                ->expireAfter($this->timeout + 60)
                ->dontRelease(),
        ];
    }

    public function handle(SightingScanner $scanner): void
    {
        $startTime = microtime(true);
        $oneHourAgo = Carbon::now()->subHour();

        LostPet::with(['location', 'petable.tags'])
            ->whereHas('petable')
            ->where('status', PostStatus::ACTIVE->value)
            ->chunkById(100, function ($lostPets) use ($scanner, $oneHourAgo): void {
                foreach ($lostPets as $lostPet) {
                    $scanner->scanLostPet($lostPet, $this->radius, $this->margin, $oneHourAgo);
                }
            });

        $elapsedTimeSecs = number_format(microtime(true) - $startTime, 2);
        logger()->info("Comparison Engine Executed Time='{$elapsedTimeSecs}' secs");
    }
}
