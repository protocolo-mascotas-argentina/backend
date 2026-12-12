<?php

namespace App\Actions;

use App\Models\Announcement;
use Carbon\Carbon;

class PostAnnouncementAction
{
    const DEFAULT_DURATION = 60;

    public function execute(string $type, string $message, ?int $durationInMinutes = null): void
    {
        $announcement = Announcement::make([
            'type' => $type,
            'message' => $message,
            'start_date' => Carbon::now(),
        ]);

        $announcement->end_date = Carbon::now()->addMinutes($durationInMinutes ?? self::DEFAULT_DURATION);

        $announcement->save();
    }
}
