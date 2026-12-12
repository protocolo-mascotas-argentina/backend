<?php

namespace App\Actions;

use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class ChangeAccountEmail
{
    /**
     * Address changes a user may make per hour. Each change mails the new
     * address right away, so the cap keeps the form from mailing strangers.
     */
    public const MAX_CHANGES_PER_HOUR = 3;

    public function __construct(private SendVerificationEmail $sendVerificationEmail) {}

    /**
     * Move the account to a new address, mark it unverified and send the
     * verification email there immediately. Any other dirty attributes on the
     * user (e.g. a new name from the profile form) are saved along with it.
     *
     * @throws ValidationException
     */
    public function execute(User $user, string $email): void
    {
        $key = 'email-change:'.$user->getKey();

        if (RateLimiter::tooManyAttempts($key, self::MAX_CHANGES_PER_HOUR)) {
            $minutes = (int) ceil(RateLimiter::availableIn($key) / 60);

            throw ValidationException::withMessages([
                'email' => trans_choice(
                    'Cambiaste tu email varias veces seguidas. Podés volver a cambiarlo en :count minuto.|Cambiaste tu email varias veces seguidas. Podés volver a cambiarlo en :count minutos.',
                    $minutes,
                ),
            ]);
        }

        RateLimiter::hit($key, 3600);

        $user->forceFill([
            'email' => $email,
            'email_verified_at' => null,
        ])->save();

        $this->sendVerificationEmail->execute($user, ignoreCooldown: true);
    }
}
