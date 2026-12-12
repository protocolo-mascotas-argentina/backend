<?php

namespace App\Console\Commands;

use App\Services\Instagram\InstagramCollaborators;
use Illuminate\Console\Command;

/**
 * Reads back whether the gatherings invited to our Instagram posts accepted:
 * a first look 6 hours after the post, the last one at 48 hours. A gathering
 * that keeps leaving invitations unanswered is paused and its admins told.
 */
class InstagramCheckCollaboratorsCommand extends Command
{
    protected $signature = 'app:instagram-check-collaborators';

    protected $description = 'Check whether invited gatherings accepted our Instagram collab posts';

    public function handle(InstagramCollaborators $collaborators): int
    {
        $this->info("Checked {$collaborators->checkDue()} invitation(s).");

        return self::SUCCESS;
    }
}
