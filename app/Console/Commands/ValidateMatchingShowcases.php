<?php

namespace App\Console\Commands;

use App\Services\MatchingShowcase\ShowcaseGuard;
use Illuminate\Console\Command;

/**
 * Nightly backstop for the showcase guard: pulls off the page any showcase that
 * references a post or photo that is gone or no longer public.
 */
class ValidateMatchingShowcases extends Command
{
    /**
     * @var string
     */
    protected $signature = 'app:validate-matching-showcases';

    /**
     * @var string
     */
    protected $description = 'Flag stale matching showcases whose posts or photos are gone or no longer public';

    public function handle(ShowcaseGuard $guard): int
    {
        $this->info('Showcases flagged stale: '.$guard->validateAll());

        return self::SUCCESS;
    }
}
