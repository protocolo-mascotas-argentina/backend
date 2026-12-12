<?php

namespace App\Actions;

use App\Models\User;
use App\Services\Legal\TermsArchive;

/**
 * Records, on a new account, that it was created under the current terms:
 * every way of signing up shows "al crear tu cuenta aceptás los términos"
 * next to its button, so creating it is the acceptance.
 */
class AcceptTermsAtSignup
{
    public function __construct(private TermsArchive $terms) {}

    public function handle(User $user, ?string $ip): void
    {
        $user->forceFill([
            'signup_completed_at' => now(),
            'terms_accepted_at' => now(),
            'terms_version' => $this->terms->currentVersion(),
            'terms_accepted_ip' => $ip,
        ])->save();
    }
}
