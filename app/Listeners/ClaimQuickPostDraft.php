<?php

namespace App\Listeners;

use App\Models\User;
use App\Services\QuickPost\QuickPostDrafts;
use Illuminate\Auth\Events\Login;

/**
 * A guest who filled the quick post and then logs in or signs up (a new
 * account is logged in right away) takes the draft with them.
 */
class ClaimQuickPostDraft
{
    public function __construct(private QuickPostDrafts $drafts) {}

    public function handle(Login $event): void
    {
        if (! $event->user instanceof User) {
            return;
        }

        $this->drafts->claim(request(), $event->user);
    }
}
