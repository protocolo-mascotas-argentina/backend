<?php

namespace App\Jobs;

use App\Models\QuickSightseeing;
use App\Services\QuickSightseeingProcessorService;
use Exception;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProcessQuickSightseeingJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public readonly QuickSightseeing $quickSightseeing
    ) {}

    public function handle(QuickSightseeingProcessorService $processor): void
    {
        Log::info("ProcessQuickSightseeingJob: dispatched for QS #{$this->quickSightseeing->id}");

        try {
            DB::beginTransaction();

            $seenPet = $processor->process($this->quickSightseeing);

            Log::info("ProcessQuickSightseeingJob: created SeenPet #{$seenPet->id} from QS #{$this->quickSightseeing->id}");

            DB::commit();
        } catch (QueryException|Exception $e) {
            DB::rollBack();
            Log::error("ProcessQuickSightseeingJob: failed for QS #{$this->quickSightseeing->id}: {$e->getMessage()}");

            throw $e;
        }
    }
}
