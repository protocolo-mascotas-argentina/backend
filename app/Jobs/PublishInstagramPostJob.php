<?php

namespace App\Jobs;

use App\Models\InstagramPost;
use App\Services\Instagram\InstagramPetPublishing;
use App\Services\Instagram\InstagramSchedule;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Sends one recorded case to Instagram. Never retried: a timeout after Meta
 * accepted the post would publish it twice, so a failure is written on the
 * row and a person decides whether to try again.
 */
class PublishInstagramPostJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    /**
     * Ten carousel items waiting on Meta's processing, plus the photos.
     */
    public int $timeout = 600;

    public function __construct(public InstagramPost $instagramPost) {}

    public function handle(InstagramPetPublishing $publishing, InstagramSchedule $schedule): void
    {
        $schedule->settled($publishing->publish($this->instagramPost->fresh() ?? $this->instagramPost));
    }
}
