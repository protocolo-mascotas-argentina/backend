<?php

namespace App\Actions;

use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class SendVerificationEmail
{
    /**
     * Seconds a user waits between two verification emails.
     */
    public const COOLDOWN_SECONDS = 300;

    /**
     * Send the verification email, at most one per cooldown. Every send
     * restarts the cooldown. Over the limit the user gets a message on the
     * email field instead of a 429.
     *
     * $ignoreCooldown is for a freshly changed address, which has never been
     * mailed and must not wait on sends that went to the old one.
     *
     * @throws ValidationException
     */
    public function execute(User $user, bool $ignoreCooldown = false): void
    {
        $key = 'verification-email:'.$user->getKey();

        if (! $ignoreCooldown && RateLimiter::tooManyAttempts($key, 1)) {
            $minutes = (int) ceil(RateLimiter::availableIn($key) / 60);

            throw ValidationException::withMessages([
                'email' => trans_choice(
                    'Ya te enviamos un email de verificación. Podés pedir otro en :count minuto.|Ya te enviamos un email de verificación. Podés pedir otro en :count minutos.',
                    $minutes,
                ),
            ]);
        }

        RateLimiter::clear($key);
        RateLimiter::hit($key, self::COOLDOWN_SECONDS);

        $user->sendEmailVerificationNotification();
    }
}
