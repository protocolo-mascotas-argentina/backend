<?php

namespace App\Jobs;

use App\Actions\RunPhotoLookup;
use App\Enums\PhotoLookupStatus;
use App\Models\PhotoLookup;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

/**
 * Runs a "buscar por foto" search off the request, on the photo similarity
 * queue. The results page polls the lookup until it leaves the running states.
 */
class RunPhotoLookupJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public int $timeout = 300;

    public function __construct(public PhotoLookup $lookup)
    {
        $this->onQueue((string) config('biz.photo_similarity.queue', 'photo-similarity'));
    }

    public function handle(RunPhotoLookup $action): void
    {
        $action->execute($this->lookup);
    }

    public function failed(Throwable $exception): void
    {
        $this->lookup->update([
            'status' => PhotoLookupStatus::Failed,
            'error' => $exception->getMessage(),
            'completed_at' => now(),
        ]);
    }
}
