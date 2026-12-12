<?php

namespace App\Jobs;

use App\Models\LostPet;
use App\Notifications\NewMatches;
use App\Services\Comparison\FoundPetScanner;
use App\Utils\Enums\PostStatus;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Notification;

/**
 * Weekly safety net behind the targeted found-pet scans: walks every active
 * lost pet and rescores the pairs not compared in the last hour.
 */
class ProcessPetComparisonsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 1800;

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
            (new WithoutOverlapping('comparisons-scanner'))
                ->expireAfter($this->timeout + 60)
                ->dontRelease(),
        ];
    }

    public function handle(FoundPetScanner $scanner): void
    {
        $startTime = microtime(true);
        $oneHourAgo = Carbon::now()->subHour();
        $matchCount = 0;

        LostPet::with(['location', 'petable.tags'])
            ->where('status', PostStatus::ACTIVE->value)
            ->chunkById(100, function ($lostPets) use ($scanner, $oneHourAgo, &$matchCount): void {
                foreach ($lostPets as $lostPet) {
                    $matchCount += $scanner->scanLostPet($lostPet, $this->radius, $this->margin, $oneHourAgo);
                }
            });

        if ($matchCount > 0) {
            Notification::route('telegram', config('services.telegram-bot-api.chat_id'))
                ->notify(new NewMatches($matchCount));
        }

        $elapsedTimeSecs = number_format(microtime(true) - $startTime, 2);
        logger()->info("Comparisons Engine Executed. Elapsed Time='{$elapsedTimeSecs}' secs");
    }
}
