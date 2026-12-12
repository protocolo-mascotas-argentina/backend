<?php

namespace App\Console\Commands;

use App\Services\QuickPost\UnverifiedPosts;
use Illuminate\Console\Command;

class SweepUnverifiedPosts extends Command
{
    /**
     * @var string
     */
    protected $signature = 'app:sweep-unverified-posts';

    /**
     * @var string
     */
    protected $description = 'Remind quick posts whose e-mail is still unconfirmed after 24 hours and hide them after 48';

    public function handle(UnverifiedPosts $unverifiedPosts): int
    {
        $result = $unverifiedPosts->sweep();

        $this->info("Reminded {$result['reminded']}, hid {$result['hidden']}.");

        return self::SUCCESS;
    }
}
