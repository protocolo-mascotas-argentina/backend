<?php

namespace App\Listeners;

use App\Models\User;
use App\Services\QuickPost\QuickPostDrafts;
use Illuminate\Auth\Events\Verified;

/**
 * The verification link is often opened on another device, where nothing
 * remembers the form the family was publishing. Send them back to it.
 */
class ResumeQuickPostOnVerification
{
    public function __construct(private QuickPostDrafts $drafts) {}

    public function handle(Verified $event): void
    {
        if (! $event->user instanceof User || ! request()->hasSession() || request()->session()->has('url.intended')) {
            return;
        }

        $draft = $this->drafts->awaitingPublication($event->user);

        if ($draft === null) {
            return;
        }

        request()->session()->put('url.intended', route('quick-post.'.$draft->kind()->value.'.resume'));
    }
}
